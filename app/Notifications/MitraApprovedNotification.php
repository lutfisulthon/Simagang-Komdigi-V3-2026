<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Ke akun mitra: akunnya disetujui admin. */
class MitraApprovedNotification extends Notification implements ShouldQueue
{
    use \App\Notifications\Concerns\RespectsPreferencesAndEmail;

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

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Akun mitra Anda disetujui')
            ->greeting('Halo, ' . $notifiable->name)
            ->line('Akun mitra Anda di Simagang sudah disetujui. Semua menu sudah bisa dipakai.')
            ->action('Buka Simagang', route('mitra.verifikasi.show'));
    }
}
