<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Services\BookingService;
use App\Services\Draft;
use App\Services\RoomCatalog;
use Illuminate\Http\Request;

/** Dari halaman detail kamar: periksa tanggal, jumlah tamu (maks. sesuai kapasitas kamar), dan stok, lalu lanjut ke data pemesan. */
class BookingController extends Controller
{
    public function mulai(Request $request, RoomCatalog $catalog, BookingService $booking, Draft $draft)
    {
        $t = $catalog->byId($request->input('room_type_id', ''));
        if (!$t) return redirect()->route('katalog');
        $back = route('kamar.detail', $t['slug']);

        $in = (string) $request->input('check_in', '');
        $out = (string) $request->input('check_out', '');
        $guests = (int) preg_replace('/\D/', '', (string) $request->input('guests', ''));

        $err = $booking->validateDates($in, $out);
        if (!$err && $guests < 1) $err = __('Isi jumlah tamu minimal 1.');
        if (!$err && $guests > $t['capacity']) {
            $err = __('Kamar :room hanya untuk maksimal :n tamu.', ['room' => $t['name'], 'n' => $t['capacity']]);
        }
        if ($err) return redirect($back)->withInput()->with('err', $err);

        session(['search' => ['in' => $in, 'out' => $out, 'tamu' => $guests]]);

        if ($booking->availableUnits($t['id'], $in, $out) < 1) {
            return redirect($back . '?penuh=1&in=' . urlencode($in) . '&out=' . urlencode($out) . '&tamu=' . $guests);
        }

        $draft->set($t['id'], $in, $out, $guests);
        return redirect()->route('pemesan');
    }
}
