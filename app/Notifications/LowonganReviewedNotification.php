<?php

namespace App\Notifications;

use App\Models\Lowongan;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Ke akun industri: lowongannya disetujui atau ditolak admin. */
class LowonganReviewedNotification extends Notification implements ShouldQueue
{
    use \App\Notifications\Concerns\RespectsPreferencesAndEmail;

    private int $lowonganId;
    private string $judul;
    private bool $disetujui;

    public function preferenceType(): string
    {
        return 'lowongan_reviewed';
    }

    public function __construct(Lowongan $lowongan)
    {
        $this->lowonganId = $lowongan->id;
        $this->judul = $lowongan->judul_lowongan ?: (string) $lowongan->posisi_magang;
        $this->disetujui = $lowongan->status_verifikasi === 'disetujui';
    }

    private function hasil(): string
    {
        return $this->disetujui ? 'Lowongan disetujui' : 'Lowongan ditolak';
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->preferenceType(),
            'lowongan_id' => $this->lowonganId,
            'title' => $this->hasil(),
            'body' => $this->judul,
            'message' => "{$this->hasil()}: {$this->judul}",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->hasil()}: {$this->judul}")
            ->greeting('Halo, ' . $notifiable->name)
            ->line($this->disetujui
                ? "Lowongan \"{$this->judul}\" disetujui admin. Selama statusnya dibuka, lowongan ini bisa dilihat dan dilamar kampus atau sekolah."
                : "Lowongan \"{$this->judul}\" belum dapat disetujui admin, jadi tidak ditampilkan ke kampus atau sekolah.")
            ->action('Lihat lowongan', route('industri.lowongan.show', $this->lowonganId));
    }
}
