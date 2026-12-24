<?php

namespace App\Support;

use App\Models\Industri;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/** Kantor yang datanya sedang dilihat super admin di halaman operasional admin (disimpan di sesi). */
class KantorDilihat
{
    public const SESI = 'kantor_dilihat';
    public const ATRIBUT = 'kantorDilihat';
    public const SEMUA = 'semua';

    /** Id tenant atau 'semua'. Selain super admin selalu BBLSDM. */
    public static function pilihan(?User $user, Tenant $pusat): int|string
    {
        $nilai = $user?->isSuperAdmin() ? session(self::SESI) : null;

        return match (true) {
            $nilai === self::SEMUA => self::SEMUA,
            $nilai !== null && self::daftar()->has((int) $nilai) => (int) $nilai,
            default => $pusat->id,
        };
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

    /** Pilihan pada halaman ini; null di halaman yang memang tidak disaring per kantor. */
    public static function diHalamanIni(): int|string|null
    {
        return request()->attributes->get(self::ATRIBUT);
    }

    public static function semua(): bool
    {
        return self::diHalamanIni() === self::SEMUA;
    }

    public static function hanyaLihat(): bool
    {
        $pilihan = self::diHalamanIni();

        return $pilihan !== null && $pilihan !== Tenant::pusat()?->id;
    }

    /**
     * Halaman daftar dari menu pada $path. Halaman detail tidak dipakai karena
     * datanya belum tentu milik kantor yang baru dipilih.
     */
    public static function halamanDaftar(string $path): string
    {
        $menu = explode('/', trim($path, '/'))[1] ?? '';
        $menu = $menu === 'certificates' ? 'report' : $menu;

        return Route::has("admin.{$menu}.index") ? route("admin.{$menu}.index") : route('admin.dashboard');
    }
}
