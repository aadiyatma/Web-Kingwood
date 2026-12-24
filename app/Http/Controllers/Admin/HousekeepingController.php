<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use App\Models\Reservasi;
use App\Services\BookingService;
use Illuminate\Http\Request;

class HousekeepingController extends Controller
{
    public function index(Request $request, BookingService $booking)
    {
        $booking->expireReservations();
        $f = (string) $request->query('f', '');
        $today = date('Y-m-d');

        $q = Kamar::orderBy('nomor_kamar');
        if (in_array($f, ['Tersedia', 'Dipesan'], true)) $q->where('status_kamar', $f);
        $kamar = $q->get();

        // reservasi aktif/mendatang semua kamar dimuat sekali, lalu dipetakan per kamar
        $res = Reservasi::with('tamu')->whereIn('status_reservasi', ['Pending', 'Sukses'])
            ->where('tgl_checkout', '>', $today)->get()->groupBy('id_kamar');

        $by = [];
        foreach ($kamar as $k) {
            $rs = $res->get($k->id_kamar, collect());
            $aktif = $rs->first(fn ($r) => $r->status_reservasi === 'Sukses' && $r->tgl_checkin <= $today && $r->tgl_checkout > $today);
            $next = $rs->filter(fn ($r) => $r->tgl_checkin > $today)->min('tgl_checkin');
            $k->tamu_aktif = $aktif?->tamu->nama_lengkap;
            $k->berikutnya = $next;
            $by[$k->nama_kamar][] = $k;
        }

        $cnt = Kamar::selectRaw('status_kamar, COUNT(*) as c')->groupBy('status_kamar')->pluck('c', 'status_kamar')->all();

        return view('admin.housekeeping', compact('by', 'cnt', 'f'));
    }

    public function update(Request $request)
    {
        $new = (string) $request->input('status', '');
        if (in_array($new, ['Tersedia', 'Dipesan'], true)) {
            Kamar::where('id_kamar', (int) $request->input('id_kamar'))->update(['status_kamar' => $new]);
            session()->flash('ok', __('Status kamar diperbarui menjadi :status.', ['status' => status_label($new)]));
        }
        return redirect()->route('admin.housekeeping', $request->query('f') ? ['f' => $request->query('f')] : []);
    }
}
