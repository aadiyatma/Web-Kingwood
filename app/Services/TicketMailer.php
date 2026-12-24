<?php

namespace App\Services;

use App\Mail\ETicketMail;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mengirim e-ticket ke email tamu setelah reservasi Sukses (dibayar / walk-in), dan untuk kirim ulang oleh admin.
 * Kegagalan kirim email TIDAK boleh menggagalkan pembayaran: error dicatat di log dan admin bisa kirim ulang.
 */
class TicketMailer
{
    /** Data e-ticket, dikelompokkan per email tamu. Hanya reservasi berstatus Sukses. */
    public function build(array $reservasiIds): array
    {
        $rows = Reservasi::with(['tamu', 'kamar', 'pembayaran'])
            ->whereIn('id_reservasi', $reservasiIds)->where('status_reservasi', 'Sukses')
            ->orderBy('id_reservasi')->get();

        $tickets = [];
        foreach ($rows->groupBy(fn ($r) => $r->tamu->email) as $email => $group) {
            $first = $group->first();
            $pays = $group->map(fn ($r) => $r->pembayaran->sortBy('id_pembayaran')->first());   // pembayaran awal tiap kamar
            $p0 = $pays->first();
            $idrKnown = $pays->every(fn ($p) => $p->total_idr !== null);

            $tickets[] = [
                'email'   => $email,
                'name'    => $first->tamu->nama_lengkap,
                'phone'   => $first->tamu->no_hp,
                'special' => $first->permintaan_khusus,
                'rooms'   => $group->map(fn ($r) => [
                    'code' => kode_booking((int) $r->id_reservasi), 'room' => $r->kamar->nama_kamar, 'room_no' => $r->kamar->nomor_kamar,
                    'check_in' => $r->tgl_checkin, 'check_out' => $r->tgl_checkout,
                    'nights' => jml_malam($r->tgl_checkin, $r->tgl_checkout), 'guests' => $r->jumlah_tamu,
                ])->values()->all(),
                'total'   => (int) $pays->sum('total_bayar'),
                'idr'     => $idrKnown ? (int) $pays->sum('total_idr') : null,
                'method'  => $p0->metode_bayar,
                'order_id' => $p0->kode_va,
                'voucher' => $p0->kode_referal,
                'status_url' => $p0->kode_va ? route('konfirmasi', $p0->kode_va) : null,
                'ids'     => $group->pluck('id_reservasi')->all(),
            ];
        }
        return $tickets;
    }

    /** Kirim e-ticket. Mengembalikan true bila semua email terkirim. */
    public function send(array $reservasiIds): bool
    {
        $allOk = true;
        foreach ($this->build($reservasiIds) as $ticket) {
            try {
                $this->deliver($ticket['email'], new ETicketMail($ticket));
                Pembayaran::whereIn('id_reservasi', $ticket['ids'])->update(['eticket_sent_at' => date('Y-m-d H:i:s')]);
            } catch (Throwable $e) {
                $allOk = false;
                Log::error('E-ticket gagal dikirim', ['email' => $ticket['email'], 'ids' => $ticket['ids'], 'error' => $e->getMessage()]);
            }
        }
        return $allOk;
    }

    protected function deliver(string $to, ETicketMail $mail): void
    {
        Mail::to($to)->send($mail);
    }
}
