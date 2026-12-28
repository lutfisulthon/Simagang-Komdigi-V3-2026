<?php

namespace App\Notifications;

use App\Models\FinalReport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Ke peserta: laporan akhirnya disetujui, ditolak, atau perlu direvisi. */
class ReportReviewedNotification extends Notification implements ShouldQueue
{
    use \App\Notifications\Concerns\RespectsPreferencesAndEmail;

    private int $laporanId;
    private string $hasil;
    private ?string $nilai;
    private ?string $catatan;

    public function preferenceType(): string
    {
        return 'report_reviewed';
    }

    public function __construct(FinalReport $laporan)
    {
        $this->laporanId = $laporan->id;
        $this->hasil = match (true) {
            (bool) $laporan->needs_revision => 'Laporan akhir perlu direvisi',
            $laporan->status === 'approved' => 'Laporan akhir disetujui',
            default => 'Laporan akhir ditolak',
        };
        $this->nilai = $laporan->status === 'approved' && $laporan->score !== null ? "{$laporan->grade} ({$laporan->score})" : null;
        $this->catatan = $laporan->admin_note;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->preferenceType(),
            'report_id' => $this->laporanId,
            'title' => $this->hasil,
            'body' => implode(' · ', array_filter([$this->nilai ? "Nilai {$this->nilai}" : null, $this->catatan ? Str::limit($this->catatan, 100) : null])) ?: null,
            'message' => $this->hasil,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->hasil)
            ->greeting('Halo, ' . $notifiable->name)
            ->line("{$this->hasil}.");

        if ($this->nilai) {
            $mail->line("Nilai: {$this->nilai}");
        }

        if ($this->catatan) {
            $mail->line("Catatan: {$this->catatan}");
        }

        return $mail->action('Buka laporan akhir', route('intern.report.index'));
    }
}
