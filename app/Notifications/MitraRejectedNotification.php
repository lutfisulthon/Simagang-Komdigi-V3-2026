<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/** Ke akun mitra: pengajuannya ditolak, beserta alasannya. */
class MitraRejectedNotification extends Notification
{
    use \App\Notifications\Concerns\RespectsPreferences;

    public function preferenceType(): string
    {
        return 'mitra_rejected';
    }

    public function __construct(private User $admin, private string $alasan)
    {
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->preferenceType(),
            'title' => 'Pengajuan akun mitra ditolak',
            'body' => 'Alasan: ' . $this->alasan,
            'message' => 'Pengajuan akun mitra ditolak',
            'actor_id' => $this->admin->id,
            'actor_name' => $this->admin->name,
        ];
    }
}
