<?php

namespace App\Services;

use App\Models\HariLibur;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use Carbon\Carbon;

/**
 * Hari libur per kantor: akhir pekan, daftar resmi (config/hari_libur.php), lalu pengaturan kantor (HariLibur).
 * Tanpa $tenantId dipakai kantor yang sedang aktif; tanpa kantor sama sekali hanya daftar resmi yang berlaku.
 */
class HolidayService
{
    /** Libur nasional dan cuti bersama menurut SKB 3 Menteri: ['YYYY-MM-DD' => nama]. */
    public static function liburResmi(int $year): array
    {
        return config("hari_libur.{$year}") ?? [];
    }

    public static function isHoliday(Carbon $date, ?int $tenantId = null): bool
    {
        return self::getHolidayName($date, $tenantId) !== null;
    }

    /**
     * Cek apakah hari Sabtu atau Minggu.
     */
    public static function isWeekend(Carbon $date): bool
    {
        return $date->isSaturday() || $date->isSunday();
    }

    /**
     * Cek apakah tanggal ditandai libur (libur resmi atau libur kantor), di luar akhir pekan biasa.
     */
    public static function isNationalHoliday(Carbon $date, ?int $tenantId = null): bool
    {
        return self::namaTanggalMerah($date, $tenantId) !== null;
    }

    /**
     * Ambil nama hari libur untuk tanggal tertentu; NULL bila hari kerja.
     */
    public static function getHolidayName(Carbon $date, ?int $tenantId = null): ?string
    {
        if (self::isWeekend($date)) {
            return $date->isSaturday() ? 'Sabtu' : 'Minggu';
        }

        return self::namaTanggalMerah($date, $tenantId);
    }

    private static function namaTanggalMerah(Carbon $date, ?int $tenantId): ?string
    {
        $tenantId ??= Tenant::currentId();
        $tanggal = $date->toDateString();

        $kantor = $tenantId === null ? null : HariLibur::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantId)
            ->where('tanggal', $tanggal)
            ->first();

        if ($kantor) {
            return $kantor->jenis === HariLibur::MASUK ? null : ($kantor->keterangan ?: 'Libur kantor');
        }

        return self::liburResmi($date->year)[$tanggal] ?? null;
    }
}
