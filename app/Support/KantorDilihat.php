<?php

namespace App\Support;

use App\Models\Industri;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/** Kantor yang datanya sedang dibuka super admin di halaman operasional admin (disimpan di sesi). */
class KantorDilihat
{
    public const SESI = 'kantor_dilihat';
    public const ATRIBUT = 'kantorDilihat';
    public const SEMUA = 'semua';

    /** Pilihan di menu yang tindakannya memang boleh lintas kantor (verifikasi, mitra, moderasi, workspace, dst.). */
    private const ATRIBUT_MENU = 'kantorDiMenu';

    /** Halaman daftar yang nama rutenya tidak sama dengan alamatnya. */
    private const MENU = [
        'chat-publik' => 'public-chat.index',
        'workspace' => 'workspace.index',
        'admin/certificates' => 'admin.report.index',
        'admin/chat-publik' => 'admin.public-chat.index',
        'admin/verifikasi-lowongan' => 'admin.verifikasi.index',
        'admin/monitoring/industri' => 'admin.monitoring.industri.index',
    ];

    /** Id tenant atau 'semua'. Super admin mulai dari semua kantor; admin lain selalu BBLSDM. */
    public static function pilihan(?User $user, Tenant $pusat): int|string
    {
        if (! $user?->isSuperAdmin()) {
            return $pusat->id;
        }

        $nilai = (int) session(self::SESI);

        return $nilai && self::daftar()->has($nilai) ? $nilai : self::SEMUA;
    }

    /** BBLSDM dan semua kantor yang sudah disetujui (termasuk yang dinonaktifkan), id => nama. */
    public static function daftar(): Collection
    {
        return Tenant::where('kode', Tenant::KODE_PUSAT)
            ->orWhereIn('industri_id', Industri::withoutGlobalScope(TenantScope::class)->where('status', 'disetujui')->select('id'))
            ->orderByRaw('kode = ? desc', [Tenant::KODE_PUSAT])
            ->orderBy('nama_tenant')
            ->pluck('nama_tenant', 'id');
    }

    /** Nama kantor pemilik data; data lama tanpa kantor ikut BBLSDM. */
    public static function nama(?int $tenantId): string
    {
        $nama = once(fn () => Tenant::orderByRaw('kode = ? desc', [Tenant::KODE_PUSAT])->pluck('nama_tenant', 'id'));

        return $nama[$tenantId] ?? $nama->first() ?? 'BBLSDM';
    }

    /** Pilihan pada halaman ini; null di halaman yang memang tidak disaring per kantor. */
    public static function diHalamanIni(): int|string|null
    {
        return request()->attributes->get(self::ATRIBUT);
    }

    /** Pilihan untuk pil di bar atas; null bila halaman ini tidak mengikuti pilihan kantor. */
    public static function untukPil(): int|string|null
    {
        return self::diHalamanIni() ?? request()->attributes->get(self::ATRIBUT_MENU);
    }

    /**
     * Pakai pilihan kantor di menu yang tidak dikunci tenant-pusat, dan tampilkan pilnya.
     * Hasilnya id kantor, atau null bila tidak dibatasi (semua kantor, atau bukan super admin).
     */
    public static function diMenu(?User $user): ?int
    {
        if (! $user?->isSuperAdmin() || ! ($pusat = Tenant::pusat())) {
            return null;
        }

        $pilihan = self::pilihan($user, $pusat);
        request()->attributes->set(self::ATRIBUT_MENU, $pilihan);

        return $pilihan === self::SEMUA ? null : $pilihan;
    }

    /**
     * Batasi data workspace ke kantor yang dipantau: pilihan super admin (hanya di web; aplikasi mobile
     * tidak punya sesi dan tetap BBLSDM), selain itu kantornya sendiri.
     */
    public static function saringPantauan($query, User $user, string $kolom = 'tenant_id')
    {
        $kantor = $user->kantorPantauan();
        abort_if($kantor === null, 403);

        if ($user->isSuperAdmin() && request()->hasSession() && ($pusat = Tenant::pusat())) {
            $kantor = self::pilihan($user, $pusat);
        }

        return $kantor === self::SEMUA ? $query : Tenant::saringKantor($query, $kantor, $kolom);
    }

    public static function semua(): bool
    {
        return self::diHalamanIni() === self::SEMUA;
    }

    /** Pemilihan kantor di formulir tambah data diperlukan: super admin sedang di "Semua kantor". */
    public static function perluTujuan(): bool
    {
        return auth()->user()?->isSuperAdmin() && ($pusat = Tenant::pusat())
            && self::pilihan(auth()->user(), $pusat) === self::SEMUA;
    }

    /**
     * Kantor untuk data baru yang dibuat super admin: pilihan di formulir (components/kantor-tujuan) saat
     * "Semua kantor", selain itu kantor yang sedang dipilih di bar atas. Null untuk akun lain.
     */
    public static function tujuan(Request $request): ?int
    {
        if (! $request->user()?->isSuperAdmin() || ! ($pusat = Tenant::pusat())) {
            return null;
        }

        $pilihan = self::pilihan($request->user(), $pusat);

        if ($pilihan !== self::SEMUA) {
            return $pilihan;
        }

        $dipilih = $request->input('kantor_tujuan') ?? $request->old('kantor_tujuan');
        $nilai = is_scalar($dipilih) ? (int) $dipilih : 0;

        return self::daftar()->has($nilai) ? $nilai : $pusat->id;
    }

    /**
     * Halaman daftar dari menu pada $path. Halaman detail tidak dipakai karena
     * datanya belum tentu milik kantor yang baru dipilih.
     */
    public static function halamanDaftar(string $path): string
    {
        $path = trim($path, '/');

        foreach (self::MENU as $awalan => $rute) {
            if ($path === $awalan || str_starts_with($path, $awalan . '/')) {
                return route($rute);
            }
        }

        $menu = explode('/', $path)[1] ?? '';

        return Route::has("admin.{$menu}.index") ? route("admin.{$menu}.index") : route('admin.dashboard');
    }
}
