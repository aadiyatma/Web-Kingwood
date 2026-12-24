<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Services\BookingService;
use App\Services\Recommender;
use App\Services\RoomCatalog;
use Illuminate\Http\Request;

class KatalogController extends Controller
{
    public function index(Request $request, RoomCatalog $catalog, BookingService $booking)
    {
        // tanggal pencarian
        $in = (string) $request->query('in', '');
        $out = (string) $request->query('out', '');
        $maxGuests = max(array_column($catalog->types(), 'capacity'));
        $tamu = min($maxGuests, max(1, (int) $request->query('tamu', session('search.tamu', 2))));
        $hasDates = false;
        $err = null;

        if ($in !== '' || $out !== '') {
            $err = $booking->validateDates($in, $out);
            if (!$err) {
                $hasDates = true;
                session(['search' => ['in' => $in, 'out' => $out, 'tamu' => $tamu]]);
            }
        } elseif (!empty(session('search.in')) && session('search.in') >= date('Y-m-d')) {
            $in = session('search.in');
            $out = session('search.out');
            $hasDates = true;
        }

        // preferensi untuk Content-Based Filtering
        if ($request->has('reset')) session()->forget('pref');
        if ($request->has('cari_rekomendasi')) {
            session(['pref' => [
                'goals'  => array_values(array_intersect(array_keys(Recommender::GOALS), (array) $request->query('tujuan', []))),
                'budget' => max(0, parse_money($request->query('budget', '0'))),   // ringgit -> sen
            ]]);
        }
        $pref = session('pref', ['goals' => [], 'budget' => 0]);

        $types = $catalog->types();
        $profile = Recommender::profileFromGoals($pref['goals']);
        $mode = $profile ? 'pref' : null;
        if (!$profile) {
            $profile = Recommender::profileFromViewed($types, session('viewed', []));
            $mode = $profile ? 'viewed' : null;
        }
        $ranked = $profile ? Recommender::recommend($types, $profile, (int) $pref['budget'], $tamu, null, 99) : [];

        $scoreBy = [];
        foreach ($ranked as $r) $scoreBy[$r['type']['id']] = $r['score'];

        // sisa unit per tipe (hanya jika tanggal sudah dipilih)
        $sisa = [];
        foreach ($types as $t) {
            $sisa[$t['id']] = $hasDates ? $booking->availableUnits($t['id'], $in, $out) : null;
        }

        $recs = [];
        foreach ($ranked as $r) {   // jika tanggal sudah dipilih, rekomendasikan hanya kamar yang masih tersedia
            if ($hasDates && ($sisa[$r['type']['id']] ?? 0) < 1) continue;
            $recs[] = $r;
            if (count($recs) >= 3) break;
        }
        if (!$recs) {   // belum ada profil: tampilkan pilihan editor
            foreach ($types as $t) {
                if (!empty($t['rec_label'])) $recs[] = ['type' => $t, 'score' => null, 'reason' => $t['rec_label']];
            }
        }

        $qs = $hasDates ? '?in=' . urlencode($in) . '&out=' . urlencode($out) . '&tamu=' . $tamu : '';

        return view('guest.katalog', compact('types', 'in', 'out', 'tamu', 'maxGuests', 'hasDates', 'err', 'pref', 'mode', 'scoreBy', 'sisa', 'recs', 'qs'));
    }

    public function show(Request $request, string $slug, RoomCatalog $catalog, BookingService $booking)
    {
        $t = $catalog->bySlug($slug);
        abort_unless($t, 404, __('Kamar tidak ditemukan.'));

        $s = session('search', []);
        $in = (string) $request->query('in', $s['in'] ?? '');
        $out = (string) $request->query('out', $s['out'] ?? '');
        $tamu = min($t['capacity'], max(1, (int) $request->query('tamu', $s['tamu'] ?? 2)));   // tidak melebihi kapasitas kamar
        $penuh = $request->has('penuh');

        session(['viewed' => array_slice(array_values(array_unique(array_merge([(string) $t['id']], session('viewed', [])))), 0, 5)]);

        $all = $catalog->types();
        // Content-Based Filtering item-ke-item: kamar lain yang karakternya paling mirip
        $others = Recommender::recommend($all, Recommender::traitsVec($t), 0, 0, (string) $t['id'], 3, true);

        $alts = [];   // kamar penuh -> rekomendasi kamar serupa yang masih tersedia di tanggal yang sama
        if ($penuh && $in && $out && !$booking->validateDates($in, $out)) {
            foreach (Recommender::recommend($all, Recommender::traitsVec($t), 0, 0, (string) $t['id'], 6, true) as $rec) {
                if ($booking->availableUnits($rec['type']['id'], $in, $out) > 0) {
                    $alts[] = $rec;
                    if (count($alts) >= 3) break;
                }
            }
        }
        $qs = ($in && $out) ? '?in=' . urlencode($in) . '&out=' . urlencode($out) . '&tamu=' . $tamu : '';

        return view('guest.detail', compact('t', 'in', 'out', 'tamu', 'penuh', 'others', 'alts', 'qs'));
    }
}
