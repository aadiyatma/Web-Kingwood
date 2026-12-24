<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Services\BookingService;

class DashboardController extends Controller
{
    public function index(BookingService $booking)
    {
        $booking->expireReservations();
        $today = date('Y-m-d');

        $st = Kamar::selectRaw('status_kamar, COUNT(*) as c')->groupBy('status_kamar')->pluck('c', 'status_kamar')->all();

        $stats = [
            'Check-in hari ini'   => Reservasi::where('tgl_checkin', $today)->where('status_reservasi', 'Sukses')->count(),
            'Check-out hari ini'  => Reservasi::where('tgl_checkout', $today)->where('status_reservasi', 'Sukses')->count(),
            'Menunggu bayar (VA)' => Reservasi::where('status_reservasi', 'Pending')->count(),
            'Tamu menginap'       => Reservasi::where('status_reservasi', 'Sukses')->where('tgl_checkin', '<=', $today)->where('tgl_checkout', '>', $today)->count(),
        ];

        $rev = (int) Pembayaran::where('status_bayar', 'Lunas')
            ->whereHas('reservasi', fn ($q) => $q->where('status_reservasi', 'Sukses')
                ->whereBetween('tgl_checkin', [date('Y-m-01'), date('Y-m-t')]))
            ->sum('total_bayar');

        $recent = Reservasi::with(['kamar', 'tamu'])->orderByDesc('id_reservasi')->limit(8)->get();

        return view('admin.index', compact('stats', 'st', 'rev', 'recent'));
    }
}
