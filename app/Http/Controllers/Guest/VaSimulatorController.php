<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Services\BookingService;
use Illuminate\Http\Request;

/** SIMULATOR BANK (khusus demo/pengujian, dalam RUPIAH seperti bank sungguhan). Di produksi diganti Midtrans. */
class VaSimulatorController extends Controller
{
    public function form(Request $request)
    {
        abort_unless(config('kingwood.va_simulator'), 404);

        return view('guest.simulasi_va', [
            'va' => preg_replace('/\D/', '', (string) $request->query('va', '')),
            'msg' => null, 'ok' => false,
        ]);
    }

    public function bayar(Request $request, BookingService $booking)
    {
        abort_unless(config('kingwood.va_simulator'), 404);

        $va = preg_replace('/\D/', '', (string) $request->input('va', ''));
        $nominal = (int) preg_replace('/\D/', '', (string) $request->input('nominal', '0'));
        $ok = false;

        $o = $booking->orderByVa($va);
        if (!$o)                                   $msg = __('Nomor VA tidak ditemukan.');
        elseif ($o['status'] === 'lunas')          $msg = __('Tagihan ini sudah dibayar.');
        elseif ($o['status'] !== 'menunggu')       $msg = __('Tagihan sudah kedaluwarsa atau dibatalkan.');
        elseif ($nominal !== (int) $o['idr_total']) $msg = __('Nominal tidak sesuai. Tagihan: :amount.', ['amount' => idr($o['idr_total'])]);
        else {
            $booking->markPaidVa($va);
            $ok = true;
            $msg = __('Pembayaran :amount berhasil. Status reservasi diperbarui menjadi Sukses (Lunas).', ['amount' => idr($o['idr_total'])]);
        }

        return view('guest.simulasi_va', compact('va', 'msg', 'ok'));
    }
}
