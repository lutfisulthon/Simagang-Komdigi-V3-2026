<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin BBLSDM punya dua peran: pengawas platform (melihat semua kantor) dan
 * pengelola magang BBLSDM sendiri. Pada halaman operasional (peserta, mentor, tim,
 * absensi, logbook, dst.) penyaring tenant dikunci ke tenant pusat, sehingga
 * data kantor lain tidak tampil dan tidak bisa diubah lewat URL langsung.
 *
 * Harus berjalan sebelum SubstituteBindings (diatur di App\Http\Kernel) agar
 * model dari URL, mis. /admin/intern/{intern}, juga ikut tersaring.
 */
class KunciTenantPusat
{
    public function handle(Request $request, Closure $next): Response
    {
        $pusat = Tenant::pusat();

        if (! $pusat) {
            return $next($request);
        }

        return Tenant::runAs($pusat, fn () => $next($request));
    }
}
