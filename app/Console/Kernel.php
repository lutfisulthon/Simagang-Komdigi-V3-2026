<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
   
    protected function schedule(Schedule $schedule): void
    {
   
        // Tiap zona diproses pukul 12:05 waktu setempat.
        foreach (array_keys(\App\Models\Tenant::ZONA_WAKTU) as $zona) {
            $schedule->command('attendance:mark-alfa', ['--zona' => $zona])
                ->dailyAt('12:05')
                ->timezone($zona);

            // Lewat tanggal selesai = alumni, dijalankan pukul 00:05 waktu setempat.
            $schedule->command('intern:mark-alumni', ['--zona' => $zona])
                ->dailyAt('00:05')
                ->timezone($zona);
        }

        $schedule->command('workspace:check-deadlines')
            ->hourly()
            ->timezone('Asia/Makassar');

        $schedule->command('workspace:notify-unread-chat')
            ->everyFifteenMinutes()
            ->timezone('Asia/Makassar');

        $schedule->command('workspace:archive-expired')
            ->dailyAt('00:10')
            ->timezone('Asia/Makassar');

        // Sertifikat yang tanggal terbitnya baru tiba, atau berkas kantornya baru lengkap.
        $schedule->command('certificate:notify-issued')
            ->dailyAt('08:00')
            ->timezone('Asia/Makassar');

        $schedule->command('public-chat:prune')
            ->dailyAt('00:20')
            ->timezone('Asia/Makassar');
    }


    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
