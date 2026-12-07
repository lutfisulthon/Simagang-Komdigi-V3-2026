<?php

namespace App\Notifications\Concerns;

use App\Notifications\Channels\FcmChannel;
use App\Services\NotificationPreferences;

/**
 * Kanal in-app (dan push ke aplikasi mobile) hanya dipakai bila user tidak mematikan
 * jenis notifikasinya (Pengaturan Notifikasi). Kelas pemakai wajib mendefinisikan preferenceType().
 */
trait RespectsPreferences
{
    /** Kunci jenis di NotificationPreferences::CATALOG. */
    abstract public function preferenceType(): string;

    public function via(object $notifiable): array
    {
        if (! app(NotificationPreferences::class)->allows($notifiable, $this->preferenceType())) {
            return [];
        }

        return FcmChannel::reaches($notifiable) ? ['database', FcmChannel::class] : ['database'];
    }
}
