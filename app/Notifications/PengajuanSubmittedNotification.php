<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/** Ke pengelola kantor: kampus/sekolah mengirim pengajuan magang baru. */
class PengajuanSubmittedNotification extends Notification implements ShouldQueue
{
    use \App\Notifications\Concerns\RespectsPreferencesAndEmail;

    /** Disalin dari pengajuan, supaya email di antrean tetap terkirim walau pengajuannya sudah dihapus. */
    private array $isi;

    public function preferenceType(): string
    {
        return 'pengajuan_submitted';
    }

    public function __construct(Pengajuan $pengajuan)
    {
        $tanggal = fn ($t) => Carbon::parse($t)->locale('id')->translatedFormat('j F Y');

        $this->isi = [
            'pengajuan_id' => $pengajuan->id,
            'institusi' => $pengajuan->institusi?->nama_institusi ?? 'Institusi',
            'lowongan' => $pengajuan->lowongan?->judul_lowongan,
            'jumlah' => $pengajuan->details()->count(),
            'no_surat' => $pengajuan->no_surat,
            'periode' => $pengajuan->start_date && $pengajuan->end_date
                ? $tanggal($pengajuan->start_date) . ' sampai ' . $tanggal($pengajuan->end_date)
                : null,
        ];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->preferenceType(),
            'pengajuan_id' => $this->isi['pengajuan_id'],
            'title' => "Pengajuan magang dari {$this->isi['institusi']}",
            'body' => "{$this->isi['jumlah']} peserta" . ($this->isi['lowongan'] ? " · {$this->isi['lowongan']}" : ''),
            'message' => "Pengajuan magang baru dari {$this->isi['institusi']}",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Pengajuan magang baru dari {$this->isi['institusi']}")
            ->greeting('Halo, ' . $notifiable->name)
            ->line("{$this->isi['institusi']} mengajukan {$this->isi['jumlah']} peserta magang.");

        foreach (['Lowongan' => 'lowongan', 'Periode' => 'periode', 'Nomor surat' => 'no_surat'] as $label => $kunci) {
            if ($this->isi[$kunci]) {
                $mail->line("{$label}: {$this->isi[$kunci]}");
            }
        }

        return $mail->action('Periksa pengajuan', self::url($notifiable, $this->isi['pengajuan_id']));
    }

    /** Akun industri dan admin BBLSDM membuka pengajuan di menu yang berbeda. */
    public static function url(object $penerima, int $pengajuanId): string
    {
        return route($penerima->isIndustri() ? 'industri.pengajuan.show' : 'admin.pengajuan.show', $pengajuanId);
    }
}
