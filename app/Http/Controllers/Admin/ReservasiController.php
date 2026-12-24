<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use App\Models\Reservasi;
use App\Services\BookingService;
use App\Services\RoomCatalog;
use App\Services\TicketMailer;
use Illuminate\Http\Request;
use RuntimeException;

class ReservasiController extends Controller
{
    public function index(Request $request, BookingService $booking)
    {
        $booking->expireReservations();
        $f = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $query = Reservasi::with(['kamar', 'tamu', 'pembayaranUtama'])->whereHas('pembayaran');
        if (in_array($f, ['Pending', 'Sukses', 'Batal'], true)) $query->where('status_reservasi', $f);
        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(function ($w) use ($like) {
                $w->whereHas('tamu', fn ($t) => $t->where('nama_lengkap', 'like', $like)->orWhere('email', 'like', $like))
                    ->orWhereHas('pembayaran', fn ($p) => $p->where('kode_va', 'like', $like));
            });
        }
        $rows = $query->orderByDesc('id_reservasi')->limit(200)->get();

        return view('admin.reservasi', compact('rows', 'f', 'q'));
    }

    public function show(int $id, BookingService $booking)
    {
        $booking->expireReservations();
        $r = Reservasi::with(['kamar', 'tamu', 'pembayaranUtama'])->findOrFail($id);
        $utama = $r->pembayaranUtama;
        $extra = (int) $r->pembayaran()->where('id_pembayaran', '<>', $utama->id_pembayaran)->sum('total_bayar');
        $n = jml_malam($r->tgl_checkin, $r->tgl_checkout);

        return view('admin.reservasi_detail', compact('r', 'utama', 'extra', 'n'));
    }

    public function lunas(int $id, BookingService $booking)
    {
        $r = Reservasi::with('pembayaranUtama')->findOrFail($id);
        $va = $r->pembayaranUtama->kode_va;
        if ($r->status_reservasi === 'Pending' && $va) {
            $booking->markPaidVa($va);
            session()->flash('ok', __('Pembayaran diverifikasi manual. Reservasi berstatus Sukses.'));
        }
        return redirect()->route('admin.reservasi.show', $id);
    }

    public function batal(int $id)
    {
        $r = Reservasi::findOrFail($id);
        if (in_array($r->status_reservasi, ['Pending', 'Sukses'], true)) {
            $r->update(['status_reservasi' => 'Batal']);
            // lepas kamar bila tidak ada lagi reservasi Sukses yang masih berjalan
            $masihAda = Reservasi::where('id_kamar', $r->id_kamar)->where('status_reservasi', 'Sukses')
                ->where('tgl_checkout', '>', date('Y-m-d'))->exists();
            if (!$masihAda) Kamar::where('id_kamar', $r->id_kamar)->update(['status_kamar' => 'Tersedia']);
            session()->flash('ok', __('Reservasi dibatalkan.'));
        }
        return redirect()->route('admin.reservasi.show', $id);
    }

    /** Form pesanan walk-in oleh resepsionis. */
    public function create(RoomCatalog $catalog)
    {
        return view('admin.reservasi_tambah', ['types' => $catalog->types()]);
    }

    public function store(Request $request, RoomCatalog $catalog, BookingService $booking)
    {
        $data = $request->validate([
            'check_in'        => ['required', 'date_format:Y-m-d'],
            'check_out'       => ['required', 'date_format:Y-m-d'],
            'room_type_id'    => ['required'],
            'nama'            => ['required', 'string', 'min:3'],
            'hp'              => ['required', function ($attr, $val, $fail) {
                if (strlen(preg_replace('/\D/', '', (string) $val)) < 9) $fail(__('Nomor HP tidak valid.'));
            }],
            'email'           => ['required', 'email'],
            'guests'          => ['required', 'integer', 'min:1'],
            'voucher'         => ['nullable', 'string', 'max:30'],
            'special_request' => ['nullable', 'string', 'max:250'],
        ], [
            'check_in.required' => __('Tanggal check-in dan check-out wajib diisi.'), 'check_in.date_format' => __('Tanggal check-in dan check-out wajib diisi.'),
            'check_out.required' => __('Tanggal check-in dan check-out wajib diisi.'), 'check_out.date_format' => __('Tanggal check-in dan check-out wajib diisi.'),
            'room_type_id.required' => __('Pilih tipe kamar.'),
            'nama.required' => __('Nama tamu minimal 3 karakter.'), 'nama.min' => __('Nama tamu minimal 3 karakter.'),
            'hp.required' => __('Nomor HP tidak valid.'),
            'email.required' => __('Email tidak valid.'), 'email.email' => __('Email tidak valid.'),
            'guests.*' => __('Jumlah tamu tidak valid.'),
            'voucher.max' => __('Kode referal terlalu panjang.'), 'special_request.max' => __('Permintaan khusus maksimal 250 karakter.'),
        ]);

        $t = $catalog->byId($data['room_type_id']);
        $err = $booking->validateDates($data['check_in'], $data['check_out']);
        if (!$err && !$t) $err = __('Pilih tipe kamar.');
        if (!$err && ((int) $data['guests'] > $t['capacity'])) $err = __('Jumlah tamu melebihi kapasitas (:n).', ['n' => $t['capacity']]);
        if ($err) return back()->withInput()->with('err', $err);

        $n = jml_malam($data['check_in'], $data['check_out']);
        $items = [[
            'type' => $t, 'name' => $t['name'], 'check_in' => $data['check_in'], 'check_out' => $data['check_out'],
            'guests' => (int) $data['guests'], 'qty' => 1, 'nights' => $n, 'price' => (int) $t['price'], 'sub' => (int) $t['price'] * $n,
        ]];

        try {
            [, $rid] = $booking->createOrder([
                'nama' => $data['nama'], 'hp' => $data['hp'], 'email' => $data['email'],
                'special_request' => $data['special_request'] ?? null,
            ], $items, $data['voucher'] ?? null, ['status' => 'lunas', 'source' => 'walkin']);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('err', $e->getMessage());
        }

        return redirect()->route('admin.reservasi.show', $rid)->with('ok', __('Pesanan kamar berhasil ditambahkan (status Sukses, Lunas).'));
    }

    /** Kirim (ulang) e-ticket ke email tamu. Untuk pesanan multi-kamar, semua kamar dalam satu pesanan ikut dikirim. */
    public function kirimTiket(int $id, TicketMailer $tickets)
    {
        $r = Reservasi::with(['tamu', 'pembayaranUtama'])->findOrFail($id);
        abort_unless($r->status_reservasi === 'Sukses', 422, __('E-ticket hanya bisa dikirim untuk reservasi yang sudah Sukses.'));

        $va = $r->pembayaranUtama->kode_va;
        $ids = $va ? \App\Models\Pembayaran::where('kode_va', $va)->pluck('id_reservasi')->all() : [$id];

        if ($tickets->send($ids)) {
            session()->flash('ok', __('E-ticket dikirim ke :email.', ['email' => $r->tamu->email]));
        } else {
            session()->flash('err', __('E-ticket gagal dikirim. Periksa pengaturan email (lihat storage/logs/laravel.log).'));
        }
        return redirect()->route('admin.reservasi.show', $id);
    }
}
