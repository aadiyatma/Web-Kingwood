<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use App\Models\Reservasi;
use App\Services\BookingService;
use Illuminate\Http\Request;
use RuntimeException;

class CheckoutController extends Controller
{
    public function index(Request $request)
    {
        $form = ['nomor' => trim((string) $request->query('nomor', '')), 'tgl' => date('Y-m-d'), 'biaya' => ''];
        return $this->page($form, null, null);
    }

    public function proses(Request $request, BookingService $booking)
    {
        $form = [
            'nomor' => trim((string) $request->input('nomor_kamar', '')),
            'tgl'   => trim((string) $request->input('tgl_checkout', '')),
            'biaya' => trim((string) $request->input('biaya_lain', '')),
        ];
        $biaya = parse_money($form['biaya']);   // ringgit -> sen
        $err = null;
        $prev = null;

        try {
            if (!ctype_digit($form['nomor'])) throw new RuntimeException(__('Nomor kamar harus berupa angka.'));

            if ($request->input('aksi') === 'konfirmasi') {
                $p = $booking->checkoutConfirm((int) $form['nomor'], $form['tgl'], $biaya);
                return redirect()->route('admin.checkout')->with('ok', $p['total'] > 0
                    ? __('Check-out kamar :no selesai. Pelunasan akhir :amount tercatat. Status kamar: Tersedia.', ['no' => (int) $form['nomor'], 'amount' => money($p['total'])])
                    : __('Check-out kamar :no selesai. Tidak ada biaya tambahan. Status kamar: Tersedia.', ['no' => (int) $form['nomor']]));
            }
            $prev = $booking->checkoutPreview((int) $form['nomor'], $form['tgl'], $biaya);   // langkah 1: hitung
        } catch (RuntimeException $e) {
            $err = $e->getMessage();
        }

        return $this->page($form, $prev, $err);
    }

    private function page(array $form, ?array $prev, ?string $err)
    {
        // daftar kamar yang sedang ditempati
        $today = date('Y-m-d');
        $occ = [];
        foreach (Kamar::where('status_kamar', 'Dipesan')->orderBy('nomor_kamar')->get() as $k) {
            $r = Reservasi::with('tamu')->where('id_kamar', $k->id_kamar)->where('status_reservasi', 'Sukses')
                ->where('tgl_checkin', '<=', $today)->orderByDesc('tgl_checkin')->first();
            if ($r) $occ[] = ['kamar' => $k, 'r' => $r];
        }

        return view('admin.checkout', compact('form', 'prev', 'err', 'occ'));
    }
}
