<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/** Ke semua admin: ada mitra yang mengajukan verifikasi akun. */
class MitraSubmittedNotification extends Notification
{
    use \App\Notifications\Concerns\RespectsPreferences;

    public function preferenceType(): string
    {
        return 'mitra_submitted';
    }

    public function __construct(
        private string $key,
        private string $nama,
        private string $jenis,
        private bool $ulang,
        private User $pengaju,
    )
    {
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->preferenceType(),
            'mitra_key' => $this->key,
            'title' => ($this->ulang ? 'Pengajuan ulang: ' : '') . $this->nama,
            'body' => ($this->jenis === 'industri' ? 'Mitra industri' : 'Mitra pendidikan') . ' menunggu verifikasi.',
            'message' => ($this->ulang ? 'Pengajuan ulang verifikasi dari ' : 'Pengajuan verifikasi dari ') . $this->nama,
            'actor_id' => $this->pengaju->id,
            'actor_name' => $this->pengaju->name,
        ];
    }
}
