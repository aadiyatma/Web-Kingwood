<?php

namespace App\Services;

use App\Models\Kamar;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\Tamu;
use DateTime;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Logika inti PMS: ketersediaan kamar, pembuatan pesanan, pembayaran VA, dan check-out.
 * (Port dari includes/functions.php versi PHP native.)
 */
class BookingService
{
    public function __construct(private RoomCatalog $catalog, private TicketMailer $tickets)
    {
    }

    /* ---------- Validasi & ketersediaan ---------- */

    public function validateDates(string $in, string $out, bool $allowPast = false): ?string
    {
        $a = DateTime::createFromFormat('Y-m-d', $in);
        $b = DateTime::createFromFormat('Y-m-d', $out);
        if (!$a || !$b) return __('Tanggal check-in dan check-out wajib diisi.');
        if (!$allowPast && $in < date('Y-m-d')) return __('Tanggal check-in tidak boleh sebelum hari ini.');
        if ($out <= $in) return __('Tanggal check-out harus setelah check-in.');
        if (jml_malam($in, $out) > 30) return __('Maksimal menginap 30 malam per reservasi.');
        return null;
    }

    /** Reservasi Pending yang VA-nya lewat batas bayar -> Batal (kamar bebas lagi). */
    public function expireReservations(): void
    {
        $ids = Pembayaran::where('status_bayar', 'Belum Lunas')
            ->whereNotNull('batas_bayar')
            ->where('batas_bayar', '<', date('Y-m-d H:i:s'))
            ->pluck('id_reservasi');
        if ($ids->isNotEmpty()) {
            Reservasi::whereIn('id_reservasi', $ids)->where('status_reservasi', 'Pending')
                ->update(['status_reservasi' => 'Batal']);
        }
    }

    /** Kamar dari reservasi yang sudah Sukses (dibayar) ditandai Dipesan. Dilepas lagi saat check-out oleh resepsionis. */
    public function setKamarDipesan(array $idKamar): void
    {
        if ($idKamar) {
            Kamar::whereIn('id_kamar', $idKamar)->update(['status_kamar' => 'Dipesan']);
        }
    }

    /** id_kamar yang kosong untuk nama_kamar tertentu pada rentang tanggal. */
    public function freeRoomIds(string $namaKamar, string $in, string $out): array
    {
        $this->expireReservations();
        $today = date('Y-m-d');

        $q = Kamar::query()->where('nama_kamar', $namaKamar)
            ->whereNotExists(function ($s) use ($in, $out) {
                $s->select(DB::raw(1))->from('reservasi')
                    ->whereColumn('reservasi.id_kamar', 'kamar.id_kamar')
                    ->whereIn('reservasi.status_reservasi', ['Pending', 'Sukses'])
                    ->where('reservasi.tgl_checkin', '<', $out)
                    ->where('reservasi.tgl_checkout', '>', $in);
            });

        // Kamar berstatus Dipesan (tanpa booking Sukses yang masih berjalan) tidak dijual untuk hari ini
        if ($in <= $today && $out > $today) {
            $q->where(function ($w) use ($today) {
                $w->where('status_kamar', '!=', 'Dipesan')
                    ->orWhereExists(function ($s) use ($today) {
                        $s->select(DB::raw(1))->from('reservasi as r2')
                            ->whereColumn('r2.id_kamar', 'kamar.id_kamar')
                            ->where('r2.status_reservasi', 'Sukses')
                            ->where('r2.tgl_checkout', '>', $today);
                    });
            });
        }

        if (DB::transactionLevel() > 0) $q->lockForUpdate();   // cegah double-booking saat membuat pesanan

        return $q->orderBy('nomor_kamar')->pluck('id_kamar')->all();
    }

    public function availableUnits($typeId, string $in, string $out): int
    {
        $t = $this->catalog->byId($typeId);
        return $t ? count($this->freeRoomIds($t['name'], $in, $out)) : 0;
    }

    /* ---------- Virtual Account (simulasi) & pesanan ---------- */

    public function newVa(): string
    {
        do {
            $va = '8808' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT)
                . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (Pembayaran::where('kode_va', $va)->exists());
        return $va;
    }

    /**
     * Buat pesanan: tamu + reservasi (1 baris per kamar fisik) + pembayaran, dalam satu transaksi.
     * $g = [nama, hp, email, special_request]; $items = hasil Draft::items().
     * $o = ['status'=>'menunggu'|'lunas']. Status 'lunas' dipakai untuk pesanan walk-in (tanpa VA).
     * Mengembalikan [kode_va|null, id_reservasi_pertama]. Melempar RuntimeException jika gagal.
     */
    public function createOrder(array $g, array $items, ?string $voucherCode, array $o = []): array
    {
        $paid = ($o['status'] ?? 'menunggu') === 'lunas';

        [$va, $first, $usedRooms, $rids] = DB::transaction(function () use ($g, $items, $voucherCode, $paid) {
            $v = Pricing::findVoucher($voucherCode);
            if ($voucherCode && !$v) throw new RuntimeException(__('Kode voucher tidak valid atau sudah tidak berlaku.'));
            if (!$items) throw new RuntimeException(__('Pilih kamar dan tanggal menginap terlebih dahulu.'));

            $tamu = Tamu::where('email', $g['email'])->where('no_hp', $g['hp'])->first();
            if ($tamu) {
                $tamu->update(['nama_lengkap' => $g['nama']]);
            } else {
                $tamu = Tamu::create(['nama_lengkap' => $g['nama'], 'email' => $g['email'], 'no_hp' => $g['hp']]);
            }

            $va = $paid ? null : $this->newVa();
            $batas = $paid ? null : date('Y-m-d H:i:s', strtotime('+' . config('kingwood.pay_deadline_hours') . ' hours'));
            $first = null;
            $usedRooms = [];
            $rids = [];

            foreach ($items as $it) {
                for ($k = 0; $k < $it['qty']; $k++) {
                    $free = $this->freeRoomIds($it['type']['name'], $it['check_in'], $it['check_out']);
                    if (!$free) throw new RuntimeException(__('Maaf, kamar :room baru saja terisi pada tanggal tersebut.', ['room' => $it['name']]));

                    $r = Reservasi::create([
                        'id_tamu' => $tamu->id_tamu, 'id_kamar' => $free[0],
                        'tgl_checkin' => $it['check_in'], 'tgl_checkout' => $it['check_out'],
                        'status_reservasi' => $paid ? 'Sukses' : 'Pending',
                        'jumlah_tamu' => max(1, (int) ceil($it['guests'] / $it['qty'])),
                        'permintaan_khusus' => $g['special_request'] ?? null,
                    ]);
                    $first = $first ?? (int) $r->id_reservasi;
                    $usedRooms[] = $free[0];
                    $rids[] = (int) $r->id_reservasi;

                    $tot = Pricing::calcTotals($it['price'] * $it['nights'], $v);
                    Pembayaran::create([
                        'id_reservasi' => $r->id_reservasi, 'kode_referal' => $v['code'] ?? null, 'kode_va' => $va,
                        'total_bayar' => $tot['total'], 'status_bayar' => $paid ? 'Lunas' : 'Belum Lunas', 'batas_bayar' => $batas,
                    ]);
                }
            }
            return [$va, $first, $usedRooms, $rids];
        });

        if ($paid) {
            $this->setKamarDipesan($usedRooms);   // reservasi Sukses -> status kamar: Dipesan
            $this->tickets->send($rids);          // pesanan walk-in langsung lunas -> kirim e-ticket
        }
        return [$va, $first];
    }

    /** Tandai satu pesanan (semua baris dengan kode_va yang sama) lunas -> reservasi Sukses. */
    public function markPaidVa(string $va): bool
    {
        $rids = null;
        $ok = DB::transaction(function () use ($va, &$rids) {
            $pays = Pembayaran::where('kode_va', $va)->where('status_bayar', 'Belum Lunas')
                ->whereHas('reservasi', fn ($q) => $q->where('status_reservasi', 'Pending'))
                ->get();
            if ($pays->isEmpty()) return false;

            Pembayaran::whereIn('id_pembayaran', $pays->pluck('id_pembayaran'))->update(['status_bayar' => 'Lunas']);

            $rids = $pays->pluck('id_reservasi')->all();
            Reservasi::whereIn('id_reservasi', $rids)->where('status_reservasi', 'Pending')->update(['status_reservasi' => 'Sukses']);
            // reservasi Sukses -> status kamar: Dipesan
            Kamar::whereIn('id_kamar', Reservasi::whereIn('id_reservasi', $rids)->pluck('id_kamar'))
                ->update(['status_kamar' => 'Dipesan']);
            return true;
        });

        if ($ok) $this->tickets->send($rids);   // pembayaran lunas -> kirim e-ticket ke email tamu (gagal kirim tidak membatalkan pembayaran)
        return $ok;
    }

    /** Batalkan semua reservasi Pending milik satu nomor VA. */
    public function cancelVa(string $va): void
    {
        $rids = Pembayaran::where('kode_va', $va)->pluck('id_reservasi');
        Reservasi::whereIn('id_reservasi', $rids)->where('status_reservasi', 'Pending')->update(['status_reservasi' => 'Batal']);
    }

    /** Data satu pesanan berdasarkan nomor VA (dipakai halaman tamu). */
    public function orderByVa(string $va): ?array
    {
        if (!preg_match('/^\d{10,20}$/', $va)) return null;
        $this->expireReservations();

        $pays = Pembayaran::with(['reservasi.kamar', 'reservasi.tamu'])->where('kode_va', $va)->get()
            ->sortBy(fn ($p) => $p->id_reservasi)->values();
        if ($pays->isEmpty()) return null;

        $active = $pays->filter(fn ($p) => $p->reservasi->status_reservasi !== 'Batal')->values();
        $status = $active->isEmpty() ? 'batal'
            : ($active->filter(fn ($p) => $p->status_bayar === 'Lunas')->count() === $active->count() ? 'lunas' : 'menunggu');
        $show = $active->isNotEmpty() ? $active : $pays;

        $first = $pays[0];
        $v = Pricing::findVoucher($first->kode_referal);
        $items = [];
        $tot = ['subtotal' => 0, 'discount' => 0, 'tax' => 0, 'total' => 0];
        $kurs = (float) ($first->kurs_idr ?: config('kingwood.myr_to_idr'));
        $idrTotal = 0;

        foreach ($show as $p) {
            $r = $p->reservasi;
            $n = jml_malam($r->tgl_checkin, $r->tgl_checkout);
            $sub = (int) $r->kamar->harga_per_malam * $n;
            $items[] = [
                'name' => $r->kamar->nama_kamar, 'check_in' => $r->tgl_checkin, 'check_out' => $r->tgl_checkout,
                'guests' => $r->jumlah_tamu, 'nights' => $n, 'price' => (int) $r->kamar->harga_per_malam, 'qty' => 1, 'sub' => $sub,
            ];
            $c = Pricing::calcTotals($sub, $v);
            $tot['subtotal'] += $c['subtotal'];
            $tot['discount'] += $c['discount'];
            $tot['tax'] += $c['tax'];
            $tot['total'] += (int) $p->total_bayar;
            $idrTotal += $p->total_idr !== null ? (int) $p->total_idr : Pricing::toIdr((int) $p->total_bayar, $kurs);
        }

        $t = $first->reservasi->tamu;
        return [
            'va' => $va, 'status' => $status, 'nama' => $t->nama_lengkap, 'email' => $t->email, 'hp' => $t->no_hp,
            'special' => $first->reservasi->permintaan_khusus, 'items' => $items, 'totals' => $tot, 'vcode' => $v['code'] ?? '',
            'batas_bayar' => $first->batas_bayar, 'booking_code' => kode_booking((int) $first->id_reservasi),
            'metode' => $first->metode_bayar, 'idr_total' => $idrTotal, 'kurs' => $kurs,
            'kamar' => $show->map(fn ($p) => $p->reservasi->kamar->nama_kamar . ' No. ' . $p->reservasi->kamar->nomor_kamar)->all(),
        ];
    }

    /* ---------- Check-out oleh resepsionis (nomor kamar + tanggal check-out) ---------- */

    /** Hitung tagihan akhir (semua jumlah dalam sen ringgit). Melempar RuntimeException jika data tidak valid. */
    public function checkoutPreview(int $nomorKamar, string $tglAktual, int $biayaLain = 0): array
    {
        $kamar = Kamar::where('nomor_kamar', $nomorKamar)->first();
        if (!$kamar) throw new RuntimeException(__('Nomor kamar tidak ditemukan.'));
        if ($kamar->status_kamar !== 'Dipesan') {
            throw new RuntimeException(__('Kamar :no sedang berstatus Tersedia (tidak ada tamu yang perlu check-out).', ['no' => $nomorKamar]));
        }

        $r = Reservasi::with('tamu')->where('id_kamar', $kamar->id_kamar)
            ->where('status_reservasi', 'Sukses')->where('tgl_checkin', '<=', date('Y-m-d'))
            ->orderByDesc('tgl_checkin')->first();
        if (!$r) throw new RuntimeException(__('Belum ada tamu yang menginap di kamar :no (reservasi baru dimulai di tanggal mendatang).', ['no' => $nomorKamar]));

        if (!DateTime::createFromFormat('Y-m-d', $tglAktual)) throw new RuntimeException(__('Tanggal check-out wajib diisi.'));
        if ($tglAktual < $r->tgl_checkin) throw new RuntimeException(__('Tanggal check-out tidak boleh sebelum check-in (:date).', ['date' => tgl($r->tgl_checkin)]));
        if ($tglAktual > date('Y-m-d')) throw new RuntimeException(__('Tanggal check-out tidak boleh melewati hari ini.'));

        $extraNights = $tglAktual > $r->tgl_checkout ? jml_malam($r->tgl_checkout, $tglAktual) : 0;
        $extraCharge = $extraNights > 0 ? Pricing::calcTotals($extraNights * (int) $kamar->harga_per_malam, null)['total'] : 0;
        $biayaLain = max(0, $biayaLain);

        return [
            'kamar' => $kamar, 'reservasi' => $r, 'tgl_aktual' => $tglAktual, 'extra_nights' => $extraNights,
            'extra_charge' => $extraCharge, 'biaya_lain' => $biayaLain, 'total' => $extraCharge + $biayaLain,
        ];
    }

    /** Konfirmasi: simpan tanggal check-out aktual, catat pelunasan akhir (jika ada), lepas kamar -> Tersedia. */
    public function checkoutConfirm(int $nomorKamar, string $tglAktual, int $biayaLain = 0): array
    {
        $p = $this->checkoutPreview($nomorKamar, $tglAktual, $biayaLain);
        DB::transaction(function () use ($p, $tglAktual) {
            $p['reservasi']->update(['tgl_checkout' => $tglAktual]);
            if ($p['total'] > 0) {
                Pembayaran::create([
                    'id_reservasi' => $p['reservasi']->id_reservasi, 'kode_referal' => null, 'kode_va' => null,
                    'total_bayar' => $p['total'], 'status_bayar' => 'Lunas', 'batas_bayar' => null,
                ]);
            }
            $p['kamar']->update(['status_kamar' => 'Tersedia']);
        });
        return $p;
    }
}
