<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/** Ke akun mitra: akunnya disetujui admin. */
class MitraApprovedNotification extends Notification
{
    use \App\Notifications\Concerns\RespectsPreferences;

    public function preferenceType(): string
    {
        return 'mitra_approved';
    }

    public function __construct(private User $admin)
    {
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->preferenceType(),
            'title' => 'Akun mitra Anda disetujui',
            'body' => 'Semua menu sudah bisa dipakai.',
            'message' => 'Akun mitra Anda disetujui',
            'actor_id' => $this->admin->id,
            'actor_name' => $this->admin->name,
        ];
    }
}
