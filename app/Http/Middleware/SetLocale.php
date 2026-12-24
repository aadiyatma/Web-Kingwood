<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pakai bahasa pilihan pengguna (disimpan di session), selain itu bahasa bawaan APP_LOCALE. */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = (string) $request->session()->get('locale', config('app.locale'));
        if (!array_key_exists($locale, config('kingwood.locales', []))) {
            $locale = config('app.locale');
        }
        app()->setLocale($locale);

        return $next($request);
    }
}
