<?php

namespace App\Http\Middleware;

use App\Services\MitraVerifikasiService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Mitra yang belum disetujui admin hanya boleh membuka dashboard, profil, dan status verifikasi. */
class EnsureMitraDisetujui
{
    public function handle(Request $request, Closure $next): Response
    {
        if (MitraVerifikasiService::mitraMilik($request->user())?->sudahDisetujui()) {
            return $next($request);
        }

        $pesan = 'Menu ini terbuka setelah akun Anda disetujui admin.';

        abort_if($request->expectsJson(), 403, $pesan);

        return redirect()->route('mitra.verifikasi.show')->with('info', $pesan);
    }
}
