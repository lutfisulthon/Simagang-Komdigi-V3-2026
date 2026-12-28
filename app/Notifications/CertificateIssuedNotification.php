<?php

namespace App\Notifications;

use App\Models\Certificate;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Ke peserta: sertifikat magangnya sudah terbit dan bisa diunduh. */
class CertificateIssuedNotification extends Notification implements ShouldQueue
{
    use \App\Notifications\Concerns\RespectsPreferencesAndEmail;

    private int $sertifikatId;
    private string $nomor;

    public function preferenceType(): string
    {
        return 'certificate_issued';
    }

    public function __construct(Certificate $sertifikat)
    {
        $this->sertifikatId = $sertifikat->id;
        $this->nomor = $sertifikat->certificate_number;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->preferenceType(),
            'certificate_id' => $this->sertifikatId,
            'title' => 'Sertifikat magang Anda sudah terbit',
            'body' => "Nomor {$this->nomor}",
            'message' => 'Sertifikat magang Anda sudah terbit',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Sertifikat magang Anda sudah terbit')
            ->greeting('Halo, ' . $notifiable->name)
            ->line("Sertifikat magang Anda dengan nomor {$this->nomor} sudah terbit.")
            ->line('Unduh lewat tombol "Unduh Sertifikat Magang" di dashboard.')
            ->action('Buka dashboard', route('intern.dashboard'));
    }
}
