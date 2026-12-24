<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batasi akses berdasarkan role. Manajer selalu boleh.
 * Pemakaian di route: RequireRole::class . ':Resepsionis'
 */
class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $staff = $request->session()->get('staff');
        if (!$staff) {
            return redirect()->route('admin.login');
        }
        if ($staff['role'] !== 'Manajer' && !in_array($staff['role'], $roles, true)) {
            abort(403, __('Anda tidak memiliki akses ke halaman ini.'));
        }
        return $next($request);
    }
}
