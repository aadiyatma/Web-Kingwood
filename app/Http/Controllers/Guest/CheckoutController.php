<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Services\BookingService;
use App\Services\Draft;
use App\Services\MidtransService;
use App\Services\Pricing;
use Illuminate\Http\Request;
use RuntimeException;

/** Alur pemesanan tamu: data pemesan -> pembayaran VA -> konfirmasi. */
class CheckoutController extends Controller
{
    public function pemesan(Draft $draft)
    {
        $items = $draft->items();
        if (!$items) {
            return redirect()->route('katalog')->with('err', __('Pilih kamar dan tanggal menginap terlebih dahulu.'));
        }

        $totals = Pricing::calcTotals(Draft::subtotal($items), null);
        $idrTotal = Pricing::toIdr($totals['total']);
        $vcode = '';
        $kodeDefault = '';
        $kembali = route('kamar.detail', $items[0]['type']['slug'])
            . '?in=' . urlencode($items[0]['check_in']) . '&out=' . urlencode($items[0]['check_out']) . '&tamu=' . $items[0]['guests'];

        return view('guest.pemesan', compact('items', 'vcode', 'totals', 'kodeDefault', 'idrTotal', 'kembali'));
    }

    public function simpan(Request $request, Draft $draft, BookingService $booking)
    {
        $items = $draft->items();
        if (!$items) return redirect()->route('katalog')->with('err', __('Pilih kamar dan tanggal menginap terlebih dahulu.'));

        $data = $request->validate([
            'nama'            => ['required', 'string', 'min:3'],
            'hp'              => ['required', function ($attr, $val, $fail) {
                if (strlen(preg_replace('/\D/', '', (string) $val)) < 9) $fail(__('Nomor HP/WhatsApp tidak valid.'));
            }],
            'email'           => ['required', 'email'],
            'special_request' => ['nullable', 'string', 'max:250'],
            'kode'            => ['nullable', 'string', 'max:30'],
            'setuju'          => ['accepted'],
        ], [
            'nama.required'  => __('Nama lengkap minimal 3 karakter.'),
            'nama.min'       => __('Nama lengkap minimal 3 karakter.'),
            'hp.required'    => __('Nomor HP/WhatsApp tidak valid.'),
            'email.required' => __('Alamat email tidak valid.'),
            'email.email'    => __('Alamat email tidak valid.'),
            'special_request.max' => __('Permintaan khusus maksimal 250 karakter.'),
            'kode.max'       => __('Kode referal terlalu panjang.'),
            'setuju.accepted' => __('Anda harus menyetujui syarat reservasi dan kebijakan privasi.'),
        ]);

        $hp = preg_replace('/[^0-9+]/', '', $data['hp']);
        $kode = strtoupper(trim((string) ($data['kode'] ?? '')));
        if ($kode !== '' && !Pricing::findVoucher($kode)) {   // kode referal tidak valid -> hitung total bayar normal
            session()->flash('warn', __('Kode referal ":code" tidak valid, tagihan dihitung dengan harga normal.', ['code' => $kode]));
            $kode = '';
        }

        try {
            [$va] = $booking->createOrder([
                'nama' => $data['nama'], 'hp' => $hp, 'email' => $data['email'],
                'special_request' => $data['special_request'] ?? null,
            ], $items, $kode ?: null);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('err', $e->getMessage());
        }

        $draft->clear();
        return redirect()->route('pembayaran', $va);
    }

    public function pembayaran(string $va, BookingService $booking, MidtransService $midtrans)
    {
        $va = preg_replace('/\D/', '', $va);
        $o = $booking->orderByVa($va);
        abort_unless($o, 404, __('Pesanan tidak ditemukan.'));

        if ($o['status'] === 'menunggu' && $midtrans->enabled()) {   // selaraskan dengan Midtrans (berguna jika webhook belum/tak sampai)
            $midtrans->sync($va);
            $o = $booking->orderByVa($va);
        }
        if ($o['status'] === 'lunas') return redirect()->route('konfirmasi', $o['va']);

        return view('guest.pembayaran', [
            'o' => $o, 'items' => $o['items'], 'totals' => $o['totals'], 'vcode' => $o['vcode'],
            'aktif' => $o['status'] === 'menunggu', 'idrTotal' => $o['idr_total'], 'kurs' => $o['kurs'],
            'midtrans' => $midtrans->enabled(), 'snapJs' => $midtrans->snapJsUrl(), 'clientKey' => $midtrans->clientKey(),
        ]);
    }

    public function konfirmasi(string $va, BookingService $booking)
    {
        $o = $booking->orderByVa(preg_replace('/\D/', '', $va));
        abort_unless($o, 404, __('Pesanan tidak ditemukan.'));
        if ($o['status'] === 'menunggu') return redirect()->route('pembayaran', $o['va']);

        return view('guest.konfirmasi', [
            'o' => $o, 'items' => $o['items'], 'totals' => $o['totals'], 'vcode' => $o['vcode'],
            'lunas' => $o['status'] === 'lunas', 'ringkasan_judul' => __('Ringkasan pembayaran'), 'idrTotal' => $o['idr_total'], 'kurs' => $o['kurs'],
        ]);
    }
}
