<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    public function form()
    {
        return view('guest.status');
    }

    public function cek(Request $request)
    {
        $va = preg_replace('/\D/', '', (string) $request->input('va', ''));
        $email = trim((string) $request->input('email', ''));

        $cocok = $va !== '' && Pembayaran::where('kode_va', $va)
            ->whereHas('reservasi.tamu', fn ($q) => $q->where('email', $email))->exists();

        if ($cocok) return redirect()->route('konfirmasi', $va);

        return back()->withInput()->with('err', __('The order number and email do not match. Please check your details.'));
    }
}
