<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Ke akun mitra: pengajuannya ditolak, beserta alasannya. */
class MitraRejectedNotification extends Notification implements ShouldQueue
{
    use \App\Notifications\Concerns\RespectsPreferencesAndEmail;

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

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pengajuan akun mitra ditolak')
            ->greeting('Halo, ' . $notifiable->name)
            ->line('Pengajuan akun mitra Anda di Simagang belum dapat disetujui.')
            ->line('Alasan: ' . $this->alasan)
            ->line('Perbaiki data Anda, lalu ajukan verifikasi lagi.')
            ->action('Lihat status verifikasi', route('mitra.verifikasi.show'));
    }
}
