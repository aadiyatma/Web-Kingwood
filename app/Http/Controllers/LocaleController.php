<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LocaleController extends Controller
{
    /** GET /lang/{locale}: simpan pilihan bahasa lalu kembali ke halaman sebelumnya (hanya jika di situs yang sama). */
    public function switch(Request $request, string $locale)
    {
        abort_unless(array_key_exists($locale, config('kingwood.locales', [])), 404);
        $request->session()->put('locale', $locale);

        $prev = url()->previous();
        if (parse_url($prev, PHP_URL_HOST) !== $request->getHost()) {
            $prev = route('home');
        }
        return redirect($prev);
    }
}
