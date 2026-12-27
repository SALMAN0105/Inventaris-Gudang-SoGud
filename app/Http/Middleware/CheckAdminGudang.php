<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akses khusus akun Admin Gudang.
 *
 * Admin biasa (role=admin tanpa tanda is_admin_gudang), super_admin,
 * instruktur, dan pegawai biasa tidak bisa melewati middleware ini.
 */
class CheckAdminGudang
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdminGudang()) {
            abort(403, 'Halaman ini khusus untuk Admin Gudang.');
        }

        return $next($request);
    }
}
