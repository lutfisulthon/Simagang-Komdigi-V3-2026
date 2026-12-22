<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman publik (beranda, daftar lowongan) menampilkan data semua kantor,
 * juga saat pengunjung sedang login sebagai pengguna salah satu kantor.
 */
class TanpaPenyaringTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        return Tenant::tanpaPenyaring(fn () => $next($request));
    }
}
