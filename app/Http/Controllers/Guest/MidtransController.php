<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Services\BookingService;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use RuntimeException;

class MidtransController extends Controller
{
    /** Dipanggil tombol "Bayar sekarang": mengembalikan token Snap untuk membuka popup. */
    public function token(string $va, MidtransService $midtrans)
    {
        try {
            return response()->json(['token' => $midtrans->tokenFor(preg_replace('/\D/', '', $va))]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /** Dipoll halaman pembayaran: menyelaraskan status dengan Midtrans lalu mengembalikan status pesanan. */
    public function status(string $va, MidtransService $midtrans, BookingService $booking)
    {
        $va = preg_replace('/\D/', '', $va);
        $midtrans->sync($va);
        $o = $booking->orderByVa($va);
        abort_unless($o, 404);

        return response()->json(['status' => $o['status']]);
    }

    /** Webhook (HTTP notification) dari Midtrans. Set URL ini di Dashboard Midtrans -> Settings -> Payment -> Notification URL. */
    public function notification(Request $request, MidtransService $midtrans)
    {
        $payload = $request->json()->all() ?: $request->all();

        if ($midtrans->handle($payload) === 'invalid_signature') {
            return response()->json(['message' => 'invalid signature'], 403);
        }
        return response()->json(['ok' => true]);   // 2xx = Midtrans tidak mengirim ulang
    }
}
