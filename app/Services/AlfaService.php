<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat Tidak Hadir (alfa) untuk peserta yang belum absen pada hari kerja.
 * Dipicu saat aplikasi dibuka (middleware CatatAlfaOtomatis) dan oleh perintah attendance:mark-alfa sebagai cadangan.
 */
class AlfaService
{
    /** Hari terlewat (mis. server mati) yang masih disusulkan. */
    public const MAKS_HARI_SUSULAN = 7;

    /** Jeda setelah absensi masuk ditutup, sama dengan jadwal pukul 12:05. */
    private const JEDA_MENIT = 5;

    private const KUNCI = 'alfa-otomatis';

    /** Dipanggil di setiap permintaan: bila tidak ada hari baru yang perlu dicatat, hanya membaca cache. */
    public function catatBilaPerlu(): void
    {
        $sampai = [];
        foreach (array_keys(Tenant::ZONA_WAKTU) as $zona) {
            $sampai[$zona] = $this->hariTerakhirSelesai($zona)->toDateString();
        }
        $penanda = implode('|', $sampai);

        if (Cache::get(self::KUNCI) === $penanda) {
            return;
        }

        Cache::lock(self::KUNCI . '-proses', 60)->get(function () use ($sampai, $penanda) {
            // Bila gagal, dicoba lagi 10 menit kemudian, bukan di setiap permintaan.
            Cache::put(self::KUNCI, $penanda, now()->addMinutes(10));

            foreach (Tenant::all() as $tenant) {
                $tanggal = Carbon::parse($sampai[$tenant->zona_waktu] ?? $sampai[TimeService::ZONA_BAWAAN]);

                if ($tenant->alfa_sampai === null || $tenant->alfa_sampai->lt($tanggal)) {
                    $this->prosesKantor($tenant, $tanggal);
                }
            }

            Cache::put(self::KUNCI, $penanda, now()->addDay());
        });
    }

    /**
     * Catat alfa kantor ini sampai $sampai (tanggal menurut zona kantor), termasuk hari yang terlewat.
     *
     * @return int jumlah alfa baru
     */
    public function prosesKantor(Tenant $tenant, Carbon $sampai): int
    {
        $sampai = Carbon::parse($sampai->toDateString());
        $jumlah = 0;

        // Peserta kantor nonaktif tidak bisa masuk untuk absen, jadi harinya dilewati dan tidak disusulkan nanti.
        if (! $tenant->dinonaktifkan()) {
            $mulai = $tenant->alfa_sampai ? Carbon::parse($tenant->alfa_sampai)->addDay() : $sampai->copy();
            $mulai = $mulai->max($sampai->copy()->subDays(self::MAKS_HARI_SUSULAN))->min($sampai);

            for ($hari = $mulai->copy(); $hari->lte($sampai); $hari->addDay()) {
                if (! HolidayService::isHoliday($hari, $tenant->id)) {
                    $jumlah += $this->catat($tenant, $hari->toDateString(), susulan: $hari->lt($sampai));
                }
            }
        }

        if ($tenant->alfa_sampai === null || $tenant->alfa_sampai->lt($sampai)) {
            $tenant->alfa_sampai = $sampai;
            $tenant->saveQuietly();
        }

        return $jumlah;
    }

    /** Hari terakhir yang jam absensi masuknya sudah lewat di zona ini: hari ini, atau kemarin. */
    private function hariTerakhirSelesai(string $zona): Carbon
    {
        $sekarang = TimeService::nowIn($zona);
        $batas = $sekarang->copy()->setTimeFromTimeString(Attendance::jamCheckIn()[1])->addMinutes(self::JEDA_MENIT);

        return $sekarang->gte($batas) ? $sekarang : $sekarang->copy()->subDay();
    }

    private function catat(Tenant $tenant, string $tanggal, bool $susulan): int
    {
        // Query langsung: tidak boleh ikut tersaring kantor milik user yang kebetulan membuka aplikasi.
        $peserta = Tenant::saringKantor(DB::table('interns'), $tenant->id)
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $tanggal)
            ->whereDate('end_date', '>=', $tanggal)
            // Hari susulan: peserta yang akunnya baru dibuat setelah tanggal itu memang belum bisa absen.
            ->when($susulan, fn ($w) => $w->where(fn ($q) => $q->whereNull('created_at')->orWhereDate('created_at', '<=', $tanggal)))
            ->whereNotExists(fn ($q) => $q->from('attendances')
                ->whereColumn('attendances.intern_id', 'interns.id')
                ->whereDate('attendances.date', $tanggal))
            ->pluck('id');

        // insertOrIgnore: aman bila cron dan pengguna memicu bersamaan (intern_id + date unik).
        return $peserta->isEmpty() ? 0 : DB::table('attendances')->insertOrIgnore($peserta->map(fn ($id) => [
            'tenant_id' => $tenant->id,
            'intern_id' => $id,
            'date' => $tanggal,
            'status' => 'alfa',
            'created_at' => now(),
            'updated_at' => now(),
        ])->all());
    }
}
