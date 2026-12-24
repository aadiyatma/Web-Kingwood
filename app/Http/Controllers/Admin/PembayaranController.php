<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Services\BookingService;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class PembayaranController extends Controller
{
    public function index(Request $request, BookingService $booking)
    {
        $booking->expireReservations();
        $f = (string) $request->query('status', '');

        // Kelompokkan baris pembayaran per nomor VA (walk-in/pelunasan tanpa VA = satu baris sendiri)
        $groups = Pembayaran::with('reservasi.tamu')->orderByDesc('id_pembayaran')->limit(1000)->get()
            ->groupBy(fn ($p) => $p->kode_va ?? 'TUNAI-' . $p->id_pembayaran)->take(200);

        $rows = [];
        foreach ($groups as $ps) {
            $n = $ps->count();
            $lunas = $ps->where('status_bayar', 'Lunas')->count();
            $batal = $ps->filter(fn ($p) => $p->reservasi->status_reservasi === 'Batal')->count();
            $st = ($batal === $n) ? 'Batal' : (($lunas === $n - $batal && $lunas > 0) ? 'Lunas' : 'Belum Lunas');
            $rows[] = [
                'nama'        => $ps->first()->reservasi->tamu->nama_lengkap,
                'kode_va'     => $ps->first()->kode_va,
                'kode_referal' => $ps->pluck('kode_referal')->filter()->first(),
                'total'       => (int) $ps->sum('total_bayar'),
                'n'           => $n,
                'batas'       => $ps->first()->batas_bayar,
                'st'          => $st,
            ];
        }
        if (in_array($f, ['Lunas', 'Belum Lunas', 'Batal'], true)) {
            $rows = array_values(array_filter($rows, fn ($r) => $r['st'] === $f));
        }

        return view('admin.pembayaran', compact('rows', 'f'));
    }

    public function lunas(Request $request, BookingService $booking)
    {
        $va = preg_replace('/\D/', '', (string) $request->input('va', ''));
        if ($va && $booking->markPaidVa($va)) {
            session()->flash('ok', __('Pembayaran diverifikasi manual. Reservasi berstatus Sukses.'));
        }
        return redirect()->route('admin.pembayaran.index');
    }

    public function batal(Request $request, BookingService $booking, MidtransService $midtrans)
    {
        $va = preg_replace('/\D/', '', (string) $request->input('va', ''));
        if ($va) {
            $booking->cancelVa($va);
            $midtrans->cancel($va);   // tamu tidak bisa lagi membayar pesanan yang dibatalkan (jika Midtrans aktif)
            session()->flash('ok', __('Pembayaran dibatalkan dan kamar dikembalikan ke stok.'));
        }
        return redirect()->route('admin.pembayaran.index');
    }
}
