<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Intern;
use App\Models\Tenant;
use App\Services\HolidayService;
use App\Services\TimeService;
use Illuminate\Console\Command;

class MarkAlfaCommand extends Command
{
    protected $signature = 'attendance:mark-alfa {--zona= : Hanya kantor di zona waktu ini, mis. Asia/Jakarta (kosong = semua)}';

    protected $description = 'Tandai otomatis alfa (tidak hadir) di akhir hari untuk intern yang belum absen pada hari kerja';

    public function handle(): int
    {
        $zona = $this->option('zona');

        if ($zona && ! array_key_exists($zona, Tenant::ZONA_WAKTU)) {
            $this->error("Zona waktu tidak dikenal: {$zona}");

            return self::FAILURE;
        }

        foreach ($zona ? [$zona] : array_keys(Tenant::ZONA_WAKTU) as $z) {
            $this->prosesZona($z);
        }

        return self::SUCCESS;
    }

    /** "Hari ini" dan batas jam dihitung menurut zona waktu kantor pesertanya. */
    private function prosesZona(string $zona): int
    {
        $nowWita = TimeService::nowIn($zona);
        $todayWita = $nowWita->toDateString();

        $checkInEnd = env('ATTENDANCE_CHECKIN_END', '10:00');
        $currentTime = $nowWita->format('H:i');

        if ($currentTime <= $checkInEnd) {
            $this->info("Belum melewati batas check-in ({$checkInEnd}) — belum ada proses alfa.");
            return self::SUCCESS;
        }

        $this->info('Memproses alfa tanggal ' . $todayWita . ' (' . Tenant::ZONA_WAKTU[$zona] . ') ...');

        // Skip jika hari Sabtu atau Minggu
        if (HolidayService::isWeekend($nowWita)) {
            $dayName = $nowWita->isSaturday() ? 'Sabtu' : 'Minggu';
            $this->info("Hari ini {$dayName} — tidak ada proses alfa.");
            return self::SUCCESS;
        }

        // Skip jika tanggal merah nasional
        if (HolidayService::isNationalHoliday($nowWita)) {
            $holidayName = HolidayService::getHolidayName($nowWita) ?? 'Hari Libur Nasional';
            $this->info("Hari ini libur ({$holidayName}) — tidak ada proses alfa.");
            return self::SUCCESS;
        }

        $interns = Intern::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q
                ->whereIn('tenant_id', Tenant::where('zona_waktu', $zona)->select('id'))
                // Peserta tanpa kantor mengikuti zona bawaan.
                ->when($zona === TimeService::ZONA_BAWAAN, fn ($w) => $w->orWhereNull('tenant_id')))
            ->whereDate('start_date', '<=', $todayWita)
            ->whereDate('end_date', '>=', $todayWita)
            ->get(['id']);

        $count = 0;
        foreach ($interns as $intern) {
            $exists = Attendance::where('intern_id', $intern->id)
                ->whereDate('date', $todayWita)
                ->exists();
            if (!$exists) {
                Attendance::create([
                    'intern_id' => $intern->id,
                    'date' => $todayWita,
                    'status' => 'alfa',
                ]);
                $count++;
            }
        }

        $this->info("Total ditandai alfa: {$count}");
        return self::SUCCESS;
    }
}


