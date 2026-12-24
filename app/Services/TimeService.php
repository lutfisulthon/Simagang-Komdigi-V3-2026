<?php

namespace App\Services;

use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class TimeService
{
    public const ZONA_BAWAAN = 'Asia/Makassar';

    /**
     * Waktu sekarang menurut zona waktu kantor yang sedang aktif (dipakai absensi dan "hari ini").
     * Akun tanpa kantor (kampus/sekolah, super admin) memakai WITA.
     */
    public static function now(): Carbon
    {
        return self::nowIn(self::zona());
    }

    public static function nowIn(string $zona): Carbon
    {
        return self::sumber()->copy()->setTimezone($zona);
    }

    /** Zona waktu kantor yang sedang aktif, mis. "Asia/Jayapura". */
    public static function zona(): string
    {
        $id = Tenant::currentId();

        return ($id ? Tenant::whereKey($id)->value('zona_waktu') : null) ?: self::ZONA_BAWAAN;
    }

    /** Singkatan zona kantor yang sedang aktif: WIB, WITA, atau WIT. */
    public static function label(): string
    {
        return Tenant::ZONA_WAKTU[self::zona()] ?? 'WITA';
    }

    /** Waktu dari WorldTimeAPI (bila diaktifkan, cache singkat) atau dari server. */
    private static function sumber(): Carbon
    {
        if (! env('ATTENDANCE_USE_EXTERNAL_TIME', false)) {
            return Carbon::now(self::ZONA_BAWAAN);
        }

        return Cache::remember('time_wita_now', 30, function () {
            try {
                $resp = @file_get_contents('http://worldtimeapi.org/api/timezone/Asia/Makassar');
                if ($resp !== false) {
                    $data = json_decode($resp, true);
                    if (isset($data['datetime'])) {
                        return Carbon::parse($data['datetime'])->setTimezone(self::ZONA_BAWAAN);
                    }
                }
            } catch (\Throwable $e) {
                // ignore and fallback
            }

            return Carbon::now(self::ZONA_BAWAAN);
        });
    }
}
