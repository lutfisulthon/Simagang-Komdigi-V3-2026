<?php

namespace App\Console\Commands;

use App\Models\Intern;
use App\Models\Tenant;
use App\Services\TimeService;
use Illuminate\Console\Command;

class MarkAlumniCommand extends Command
{
    protected $signature = 'intern:mark-alumni {--zona= : Hanya kantor di zona waktu ini, mis. Asia/Jakarta (kosong = semua)}';

    protected $description = 'Ubah peserta yang tanggal selesai magangnya sudah lewat menjadi alumni';

    public function handle(): int
    {
        $zona = $this->option('zona');

        if ($zona && ! array_key_exists($zona, Tenant::ZONA_WAKTU)) {
            $this->error("Zona waktu tidak dikenal: {$zona}");

            return self::FAILURE;
        }

        $jumlah = 0;
        foreach ($zona ? [$zona] : array_keys(Tenant::ZONA_WAKTU) as $z) {
            $jumlah += $this->prosesZona($z);
        }

        $this->info("Total menjadi alumni: {$jumlah}");

        return self::SUCCESS;
    }

    /** Hari terakhir magang masih dihitung aktif; "hari ini" mengikuti zona waktu kantor pesertanya. */
    private function prosesZona(string $zona): int
    {
        $jumlah = 0;

        Intern::query()
            ->where('is_active', true)
            ->whereDate('end_date', '<', TimeService::nowIn($zona)->toDateString())
            ->where(fn ($q) => $q
                ->whereIn('tenant_id', Tenant::where('zona_waktu', $zona)->select('id'))
                ->when($zona === TimeService::ZONA_BAWAAN, fn ($w) => $w->orWhereNull('tenant_id')))
            ->chunkById(100, function ($interns) use (&$jumlah) {
                // Satu per satu supaya InternObserver ikut mengarsipkan workspace-nya.
                foreach ($interns as $intern) {
                    $intern->update(['is_active' => false]);
                    $jumlah++;
                }
            });

        return $jumlah;
    }
}
