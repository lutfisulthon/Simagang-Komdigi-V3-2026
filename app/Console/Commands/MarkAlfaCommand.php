<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Tenant;
use App\Services\AlfaService;
use App\Services\TimeService;
use Illuminate\Console\Command;

class MarkAlfaCommand extends Command
{
    protected $signature = 'attendance:mark-alfa {--zona= : Hanya kantor di zona waktu ini, mis. Asia/Jakarta (kosong = semua)}';

    protected $description = 'Tandai otomatis alfa (tidak hadir) di akhir hari untuk intern yang belum absen pada hari kerja';

    public function handle(AlfaService $alfa): int
    {
        $zona = $this->option('zona');

        if ($zona && ! array_key_exists($zona, Tenant::ZONA_WAKTU)) {
            $this->error("Zona waktu tidak dikenal: {$zona}");

            return self::FAILURE;
        }

        foreach ($zona ? [$zona] : array_keys(Tenant::ZONA_WAKTU) as $z) {
            $this->prosesZona($alfa, $z);
        }

        return self::SUCCESS;
    }

    /** "Hari ini" dan batas jam dihitung menurut zona waktu kantor pesertanya. */
    private function prosesZona(AlfaService $alfa, string $zona): void
    {
        $sekarang = TimeService::nowIn($zona);
        $label = Tenant::ZONA_WAKTU[$zona];
        $batas = Attendance::jamCheckIn()[1];

        if ($sekarang->format('H:i') <= $batas) {
            $this->info("{$label}: belum melewati batas check-in ({$batas}), belum ada proses alfa.");

            return;
        }

        $jumlah = Tenant::where('zona_waktu', $zona)->get()->sum(fn (Tenant $t) => $alfa->prosesKantor($t, $sekarang));

        $this->info("{$label}: {$jumlah} peserta ditandai alfa sampai tanggal {$sekarang->toDateString()}.");
    }
}
