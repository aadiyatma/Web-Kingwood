<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Services\BookingService;
use App\Services\Cart;
use App\Services\Pricing;
use App\Services\RoomCatalog;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Cart $cart, BookingService $booking)
    {
        $items = $cart->items();
        $v = $cart->voucher();
        $totals = Pricing::calcTotals(Cart::subtotal($items), $v);
        $vcode = $v['code'] ?? '';

        $ok = true;
        foreach ($items as &$it) {   // validasi stok terbaru
            $it['stok'] = $booking->availableUnits($it['type']['id'], $it['check_in'], $it['check_out']);
            if ($it['stok'] < $it['qty']) $ok = false;
        }
        unset($it);

        $idrTotal = Pricing::toIdr($totals['total']);

        return view('guest.keranjang', compact('items', 'v', 'totals', 'vcode', 'ok', 'idrTotal'));
    }

    /** Cek stok lalu masukkan kamar ke keranjang (dari halaman detail kamar). */
    public function tambah(Request $request, RoomCatalog $catalog, BookingService $booking, Cart $cart)
    {
        $t = $catalog->byId($request->input('room_type_id', ''));
        if (!$t) return redirect()->route('katalog');
        $back = route('kamar.detail', $t['slug']);

        $in = (string) $request->input('check_in', '');
        $out = (string) $request->input('check_out', '');
        $guests = (int) $request->input('guests', 1);

        $err = $booking->validateDates($in, $out);
        if (!$err && ($guests < 1 || $guests > $t['capacity'])) $err = __('The number of guests exceeds the room capacity.');
        if ($err) return redirect($back)->with('err', $err);

        session(['search' => ['in' => $in, 'out' => $out, 'tamu' => $guests]]);

        // stok harus cukup untuk jumlah kamar yang sudah ada di keranjang + 1
        if ($booking->availableUnits($t['id'], $in, $out) < $cart->qtyFor($t['id'], $in, $out) + 1) {
            return redirect($back . '?penuh=1&in=' . urlencode($in) . '&out=' . urlencode($out));
        }

        $cart->add($t['id'], $in, $out, $guests);
        return redirect()->route('keranjang')->with('ok', __(':room added to your cart.', ['room' => $t['name']]));
    }

    public function hapus(int $idx, Cart $cart)
    {
        $cart->remove($idx);
        return redirect()->route('keranjang')->with('ok', __('Room removed from your cart.'));
    }

    public function voucher(Request $request)
    {
        $code = strtoupper(trim((string) $request->input('kode', '')));
        if (Pricing::findVoucher($code)) {
            session(['voucher' => $code]);
            return redirect()->route('keranjang')->with('ok', __('Code :code applied.', ['code' => $code]));
        }
        session()->forget('voucher');
        return redirect()->route('keranjang')->with('err', __('The voucher code is invalid or no longer valid.'));
    }

    public function hapusVoucher()
    {
        session()->forget('voucher');
        return redirect()->route('keranjang');
    }
}
