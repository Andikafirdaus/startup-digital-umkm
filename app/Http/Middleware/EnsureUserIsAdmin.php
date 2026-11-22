<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Izinkan akses hanya untuk user dengan role 'admin'.
     * User yang sudah login tapi bukan admin mendapat 403.
     * User yang belum login akan dialihkan ke halaman login (middleware 'auth' harus dipasang lebih dulu).
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Akses ditolak. Halaman ini khusus admin.');
        }

        return $next($request);
    }
}
