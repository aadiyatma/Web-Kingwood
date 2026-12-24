<?php

namespace App\Services;

use App\Models\Pembayaran;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Integrasi Midtrans Snap.
 * - order_id Midtrans = pembayaran.kode_va (nomor pesanan 16 digit; satu pesanan bisa berisi beberapa kamar).
 * - Harga di aplikasi dalam RINGGIT (sen), sedangkan Midtrans hanya menerima RUPIAH: total dikonversi dengan kurs
 *   config('kingwood.myr_to_idr') saat token dibuat, lalu nilai rupiah + kursnya disimpan (total_idr, kurs_idr)
 *   untuk mencocokkan nominal webhook.
 * - Status pesanan diperbarui lewat webhook (handle) atau pengecekan ke API Midtrans (sync).
 */
class MidtransService
{
    public function __construct(private BookingService $booking)
    {
    }

    public function enabled(): bool
    {
        return filled(config('midtrans.server_key')) && filled(config('midtrans.client_key'));
    }

    public function clientKey(): string
    {
        return (string) config('midtrans.client_key');
    }

    private function prod(): bool
    {
        return (bool) config('midtrans.is_production');
    }

    public function snapJsUrl(): string
    {
        return $this->prod() ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    private function snapApiUrl(): string
    {
        return $this->prod() ? 'https://app.midtrans.com/snap/v1/transactions' : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private function coreApiUrl(string $path): string
    {
        return ($this->prod() ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com') . $path;
    }

    private function http()
    {
        return Http::withBasicAuth((string) config('midtrans.server_key'), '')->acceptJson()->asJson()->timeout(15);
    }

    /* ---------------- Membuat transaksi Snap ---------------- */

    /** Baris pembayaran aktif (reservasi belum Batal) untuk satu pesanan. */
    private function activeRows(string $va)
    {
        return Pembayaran::with('reservasi.kamar')->where('kode_va', $va)->get()
            ->filter(fn ($p) => $p->reservasi->status_reservasi !== 'Batal')->values();
    }

    /** Body request Snap (dalam RUPIAH). Melempar RuntimeException jika pesanan tidak bisa dibayar. */
    public function snapPayload(string $va, ?float $rate = null): array
    {
        $rate = $rate ?? (float) config('kingwood.myr_to_idr');
        $o = $this->booking->orderByVa($va);
        if (!$o || $o['status'] !== 'menunggu') {
            throw new RuntimeException(__('Pesanan ini tidak dapat dibayar lagi (sudah lunas, kedaluwarsa, atau dibatalkan).'));
        }

        $minutes = (int) floor((strtotime($o['batas_bayar']) - time()) / 60);
        if ($minutes < 1) {
            throw new RuntimeException(__('Batas waktu pembayaran hampir habis. Silakan buat reservasi baru.'));
        }

        $items = [];
        $gross = 0;
        foreach ($this->activeRows($va) as $p) {
            $r = $p->reservasi;
            $idr = Pricing::toIdr((int) $p->total_bayar, $rate);   // sudah termasuk diskon & pajak
            $items[] = [
                'id'       => kode_booking((int) $r->id_reservasi),
                'price'    => $idr,
                'quantity' => 1,
                'name'     => mb_substr($r->kamar->nama_kamar . ' · ' . tgl($r->tgl_checkin) . '–' . tgl($r->tgl_checkout), 0, 50),
            ];
            $gross += $idr;   // jumlah item_details harus sama dengan gross_amount
        }

        return [
            'transaction_details' => ['order_id' => $va, 'gross_amount' => $gross],
            'item_details'        => $items,
            'customer_details'    => ['first_name' => mb_substr($o['nama'], 0, 100), 'email' => $o['email'], 'phone' => $o['hp']],
            'callbacks'           => ['finish' => route('konfirmasi', $va)],
            // kedaluwarsa Midtrans disamakan dengan batas bayar di sistem kita
            'expiry'              => ['start_time' => date('Y-m-d H:i:s O'), 'unit' => 'minute', 'duration' => $minutes],
        ];
    }

    /** Token Snap untuk satu pesanan. Dibuat sekali lalu disimpan (Midtrans menolak order_id yang sama dua kali). */
    public function tokenFor(string $va): string
    {
        if (!$this->enabled()) throw new RuntimeException(__('Pembayaran online belum diaktifkan.'));

        $stored = Pembayaran::where('kode_va', $va)->whereNotNull('snap_token')->value('snap_token');
        if ($stored) return $stored;

        $rate = (float) config('kingwood.myr_to_idr');
        $payload = $this->snapPayload($va, $rate);

        try {
            $res = $this->http()->post($this->snapApiUrl(), $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException(__('Tidak dapat terhubung ke Midtrans. Coba lagi sebentar lagi.'));
        }

        $token = $res->successful() ? $res->json('token') : null;
        if (!$token) {
            // klik ganda: token sudah dibuat oleh permintaan lain
            $stored = Pembayaran::where('kode_va', $va)->whereNotNull('snap_token')->value('snap_token');
            if ($stored) return $stored;

            Log::warning('Midtrans: gagal membuat token Snap', ['order_id' => $va, 'status' => $res->status(), 'body' => $res->body()]);
            throw new RuntimeException(__('Midtrans menolak permintaan pembayaran. Periksa Server Key dan mode Sandbox/Production di .env.'));
        }

        $this->rememberToken($va, $token, $rate);
        return $token;
    }

    /** Simpan token + nilai rupiah yang ditagih + kursnya (dipakai mencocokkan nominal webhook). */
    public function rememberToken(string $va, string $token, float $rate): void
    {
        foreach ($this->activeRows($va) as $p) {
            $p->update(['snap_token' => $token, 'total_idr' => Pricing::toIdr((int) $p->total_bayar, $rate), 'kurs_idr' => $rate]);
        }
    }

    /* ---------------- Status pembayaran ---------------- */

    /** signature_key = SHA512(order_id + status_code + gross_amount + ServerKey) */
    public function verifySignature(array $n): bool
    {
        $expected = hash('sha512',
            ($n['order_id'] ?? '') . ($n['status_code'] ?? '') . ($n['gross_amount'] ?? '') . (string) config('midtrans.server_key'));
        return hash_equals($expected, strtolower((string) ($n['signature_key'] ?? '')));
    }

    /**
     * Terapkan status dari webhook (atau dari API status bila $trusted).
     * Hasil: invalid_signature | unknown_order | amount_mismatch | paid | already_processed | paid_but_not_applied | cancelled | pending | ignored
     * Aman dipanggil berulang (idempotent).
     */
    public function handle(array $n, bool $trusted = false): string
    {
        if (!$trusted && !$this->verifySignature($n)) return 'invalid_signature';

        $va = (string) ($n['order_id'] ?? '');
        $rows = Pembayaran::with('reservasi')->where('kode_va', $va)->get();
        if ($rows->isEmpty()) return 'unknown_order';

        // nominal (rupiah) harus sama dengan yang kita tagihkan saat membuat token
        $gross = (int) round((float) ($n['gross_amount'] ?? 0));
        $all = (int) $rows->sum(fn ($p) => (int) $p->total_idr);
        $active = (int) $rows->filter(fn ($p) => $p->reservasi->status_reservasi !== 'Batal')->sum(fn ($p) => (int) $p->total_idr);
        if ($gross <= 0 || ($gross !== $all && $gross !== $active)) {
            Log::warning('Midtrans: nominal tidak cocok', ['order_id' => $va, 'gross' => $gross, 'tagihan_idr' => $all]);
            return 'amount_mismatch';
        }

        $status = (string) ($n['transaction_status'] ?? '');
        $fraud = (string) ($n['fraud_status'] ?? 'accept');
        $code = (string) ($n['status_code'] ?? '');

        if ($status === 'settlement' || ($status === 'capture' && $fraud === 'accept')) {
            if ($code !== '' && $code !== '200') return 'ignored';

            $ok = $this->booking->markPaidVa($va);
            $type = (string) ($n['payment_type'] ?? '');
            $bank = $n['va_numbers'][0]['bank'] ?? ($n['bank'] ?? '');
            if ($type !== '') {
                Pembayaran::where('kode_va', $va)->update(['metode_bayar' => mb_substr(trim($type . ' ' . $bank), 0, 40)]);
            }
            if ($ok) return 'paid';

            if (Pembayaran::where('kode_va', $va)->where('status_bayar', 'Belum Lunas')->exists()) {
                // uang masuk tetapi pesanan sudah dibatalkan/kedaluwarsa di sistem kita: perlu tindakan manual (refund)
                Log::error('Midtrans: pembayaran masuk untuk pesanan yang sudah tidak aktif, perlu refund/cek manual', ['order_id' => $va]);
                return 'paid_but_not_applied';
            }
            return 'already_processed';
        }

        if (in_array($status, ['cancel', 'expire'], true)) {
            $this->booking->cancelVa($va);
            return 'cancelled';
        }

        return 'pending';   // pending, deny (tamu masih bisa mencoba lagi), challenge, dll.
    }

    /** Tanya langsung ke API Midtrans (berguna di localhost yang tidak bisa menerima webhook). */
    public function sync(string $va): void
    {
        if (!$this->enabled()) return;
        if (!Pembayaran::where('kode_va', $va)->whereNotNull('snap_token')->exists()) return;   // belum pernah dibayar/dibuka

        try {
            $res = $this->http()->get($this->coreApiUrl('/v2/' . rawurlencode($va) . '/status'));
        } catch (Throwable $e) {
            Log::notice('Midtrans: gagal cek status', ['order_id' => $va, 'error' => $e->getMessage()]);
            return;
        }

        $body = $res->json();
        if (!is_array($body) || ($body['status_code'] ?? '') === '404' || empty($body['transaction_status'])) return;   // belum ada transaksi
        if (($body['order_id'] ?? '') !== $va) return;

        $this->handle($body, true);
    }

    /** Batalkan transaksi di Midtrans (best effort) agar tamu tidak bisa membayar pesanan yang sudah dibatalkan hotel. */
    public function cancel(string $va): void
    {
        if (!$this->enabled()) return;
        try {
            $this->http()->post($this->coreApiUrl('/v2/' . rawurlencode($va) . '/cancel'));
        } catch (Throwable $e) {
            Log::notice('Midtrans: gagal membatalkan transaksi', ['order_id' => $va, 'error' => $e->getMessage()]);
        }
    }
}
