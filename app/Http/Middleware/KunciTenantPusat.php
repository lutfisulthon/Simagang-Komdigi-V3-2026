<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\KantorDilihat;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin BBLSDM punya dua peran: pengawas platform (melihat semua kantor) dan
 * pengelola magang BBLSDM sendiri. Pada halaman operasional (peserta, mentor, tim,
 * absensi, logbook, dst.) penyaring tenant dikunci ke tenant pusat, sehingga
 * data kantor lain tidak tampil dan tidak bisa diubah lewat URL langsung.
 *
 * Pengecualian: super admin boleh melihat kantor lain atau semua kantor
 * (App\Support\KantorDilihat). Yang bisa diubah tetap hanya data BBLSDM.
 *
 * Harus berjalan sebelum SubstituteBindings (diatur di App\Http\Kernel) agar
 * model dari URL, mis. /admin/intern/{intern}, juga ikut tersaring.
 */
class KunciTenantPusat
{
    /** Halaman GET yang isinya formulir atau dokumen resmi BBLSDM, bukan tampilan data. */
    private const BUKAN_TAMPILAN = ['admin.*.create', 'admin.*.edit', 'admin.pengajuan.surat-balasan'];

    public function handle(Request $request, Closure $next): Response
    {
        $pusat = Tenant::pusat();

        if (! $pusat) {
            return $next($request);
        }

        $dilihat = KantorDilihat::pilihan($request->user(), $pusat);
        $request->attributes->set(KantorDilihat::ATRIBUT, $dilihat);

        if ($dilihat === $pusat->id) {
            return Tenant::runAs($pusat, fn () => $next($request));
        }

        $mengubah = ! $request->isMethodSafe() || $request->routeIs(...self::BUKAN_TAMPILAN);

        // "Semua kantor": tampilan tanpa penyaring, perubahan dikunci ke BBLSDM (data kantor lain 404).
        // Waktu dan hari libur juga memakai BBLSDM.
        if ($dilihat === KantorDilihat::SEMUA) {
            return Tenant::runAs($pusat, fn () => $mengubah
                ? $next($request)
                : Tenant::tanpaPenyaring(fn () => $next($request)));
        }

        if ($mengubah) {
            $pesan = 'Data kantor lain hanya bisa dilihat.';

            return $request->expectsJson()
                ? response()->json(['message' => $pesan], 403)
                : redirect()->to(KantorDilihat::halamanDaftar($request->path()))->with('error', $pesan);
        }

        return Tenant::runAs($dilihat, fn () => $next($request));
    }
}
