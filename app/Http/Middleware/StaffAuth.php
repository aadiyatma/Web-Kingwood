<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hanya staf yang sudah login yang boleh membuka halaman /admin. */
class StaffAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->has('staff')) {
            return redirect()->route('admin.login');
        }
        return $next($request);
    }
}
