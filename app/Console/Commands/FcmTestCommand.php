<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\FcmService;
use Illuminate\Console\Command;

/** Kirim push notification percobaan ke semua perangkat milik satu user. */
class FcmTestCommand extends Command
{
    protected $signature = 'fcm:test {email : Email user penerima} {--message=Ini notifikasi percobaan dari SIMAGANG}';

    protected $description = 'Kirim push notification percobaan (FCM) ke aplikasi mobile milik user';

    public function handle(FcmService $fcm): int
    {
        if (! $fcm->enabled()) {
            $this->error('FCM nonaktif: file service account tidak ditemukan di ' . config('services.fcm.credentials'));

            return self::FAILURE;
        }

        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('User tidak ditemukan.');

            return self::FAILURE;
        }

        $tokens = $user->fcmTokens()->pluck('token');
        if ($tokens->isEmpty()) {
            $this->warn('User ini belum punya perangkat terdaftar. Login dulu di aplikasi mobile.');

            return self::FAILURE;
        }

        $sent = 0;
        foreach ($tokens as $token) {
            $sent += $fcm->sendToToken($token, 'SIMAGANG', $this->option('message'), ['kind' => 'test']) ? 1 : 0;
        }

        $this->info("Terkirim ke {$sent} dari {$tokens->count()} perangkat.");
        if ($sent < $tokens->count()) {
            $this->line('Detail kegagalan ada di storage/logs/laravel.log.');
        }

        return $sent > 0 ? self::SUCCESS : self::FAILURE;
    }
}
