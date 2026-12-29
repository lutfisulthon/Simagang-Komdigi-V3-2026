<?php

namespace App\Http\Middleware;

use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\FinalReport;
use App\Models\Intern;
use App\Models\Logbook;
use App\Models\Lowongan;
use App\Models\Mentor;
use App\Models\Pengajuan;
use App\Models\SharingSession;
use App\Models\Team;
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
 * Pengecualian: super admin mengelola semua kantor (App\Support\KantorDilihat). Setiap perubahan
 * dijalankan atas nama satu kantor, yaitu pemilik datanya, supaya validasi, tim, mentor, jam,
 * dan notifikasinya mengikuti kantor itu dan data antarkantor tidak tercampur.
 *
 * Harus berjalan sebelum SubstituteBindings (diatur di App\Http\Kernel) agar
 * model dari URL, mis. /admin/intern/{intern}, juga ikut tersaring.
 */
class KunciTenantPusat
{
    /** Halaman GET yang isinya formulir, dokumen resmi, atau kalender satu kantor, bukan tampilan data. */
    private const MILIK_SATU_KANTOR = ['admin.*.create', 'admin.*.edit', 'admin.pengajuan.surat-balasan', 'admin.hari-libur.index'];

    /** Parameter rute => model, untuk mencari kantor pemilik data. */
    private const MODEL = [
        'attendance' => Attendance::class,
        'certificate' => Certificate::class,
        'intern' => Intern::class,
        'logbook' => Logbook::class,
        'mentor' => Mentor::class,
        'pengajuan' => Pengajuan::class,
        'report' => FinalReport::class,
        'sharing_session' => SharingSession::class,
        'team' => Team::class,
    ];

    /** Rute yang parameternya hanya bernama {id}. Mikro skill tidak ada di sini karena materinya milik semua kantor. */
    private const MODEL_ID = [
        'admin.lowongan.*' => Lowongan::class,
        'admin.pengajuan.*' => Pengajuan::class,
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $pusat = Tenant::pusat();

        if (! $pusat) {
            return $next($request);
        }

        $dilihat = KantorDilihat::pilihan($request->user(), $pusat);
        $request->attributes->set(KantorDilihat::ATRIBUT, $dilihat);

        if ($dilihat !== KantorDilihat::SEMUA) {
            return Tenant::runAs($dilihat, fn () => $next($request));
        }

        if (! $request->isMethodSafe() || $request->routeIs(...self::MILIK_SATU_KANTOR)) {
            $kantor = $this->pemilikData($request, $pusat) ?? KantorDilihat::tujuan($request) ?? $pusat->id;

            return Tenant::runAs($kantor, fn () => $next($request));
        }

        // Tampilan "Semua kantor": tanpa penyaring. Waktu dan hari libur memakai BBLSDM.
        return Tenant::runAs($pusat, fn () => Tenant::tanpaPenyaring(fn () => $next($request)));
    }

    /** Kantor pemilik data yang dibuka atau diubah; null bila rute ini tidak menunjuk data yang ada. */
    private function pemilikData(Request $request, Tenant $pusat): ?int
    {
        $rute = $request->route();
        $model = null;
        $id = null;

        foreach (self::MODEL as $nama => $kelas) {
            if ($rute->hasParameter($nama)) {
                [$model, $id] = [$kelas, $rute->parameter($nama)];
                break;
            }
        }

        if ($rute->hasParameter('id')) {
            foreach (self::MODEL_ID as $pola => $kelas) {
                if ($request->routeIs($pola)) {
                    [$model, $id] = [$kelas, $rute->parameter('id')];
                }
            }
        }

        // Penilaian sertifikat baru: mengikuti pesertanya.
        if ($request->routeIs('admin.certificates.create', 'admin.certificates.store')) {
            [$model, $id] = [Intern::class, $request->input('intern_id')];
        }

        $data = $model && is_scalar($id) ? $model::withoutGlobalScopes()->find($id) : null;

        return $data ? (int) ($data->tenant_id ?? $pusat->id) : null;
    }
}
