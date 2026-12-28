<?php

namespace App\Console\Commands;

use App\Models\Certificate;
use App\Services\MagangNotifier;
use Illuminate\Console\Command;

class CertificateNotifyIssuedCommand extends Command
{
    protected $signature = 'certificate:notify-issued';

    protected $description = 'Kabari peserta yang sertifikatnya sudah terbit dan belum dikabarkan';

    public function handle(MagangNotifier $notifier): int
    {
        $jumlah = 0;

        Certificate::query()
            ->whereNull('notified_at')
            ->whereDate('issue_date', '<=', now()->toDateString())
            ->chunkById(100, function ($daftar) use ($notifier, &$jumlah) {
                foreach ($daftar as $sertifikat) {
                    $jumlah += (int) $notifier->sertifikatTerbit($sertifikat);
                }
            });

        $this->info("Peserta dikabari: {$jumlah}");

        return self::SUCCESS;
    }
}
