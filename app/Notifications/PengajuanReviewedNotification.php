<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use App\Models\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Ke kampus/sekolah: pengajuan magangnya diterima, ditolak, atau perlu diperbaiki. */
class PengajuanReviewedNotification extends Notification implements ShouldQueue
{
    use \App\Notifications\Concerns\RespectsPreferencesAndEmail;

    /** Status pengajuan yang dikabarkan => [judul, kalimat pembuka email, tulisan tombol]. */
    public const STATUS = [
        'approved' => ['Pengajuan magang diterima', 'Pengajuan magang Anda diterima oleh', 'Lihat pengajuan'],
        'rejected' => ['Pengajuan magang ditolak', 'Mohon maaf, pengajuan magang Anda belum dapat diterima oleh', 'Lihat pengajuan'],
        'revised' => ['Pengajuan magang perlu diperbaiki', 'Pengajuan magang Anda perlu diperbaiki, menurut', 'Perbaiki pengajuan'],
    ];

    /** Disalin dari pengajuan, supaya email di antrean tetap sesuai keputusan saat itu. */
    private array $isi;

    public function preferenceType(): string
    {
        return 'pengajuan_reviewed';
    }

    public function __construct(Pengajuan $pengajuan)
    {
        $this->isi = [
            'pengajuan_id' => $pengajuan->id,
            'status' => $pengajuan->status,
            'kantor' => (Tenant::find($pengajuan->tenant_id) ?? Tenant::pusat())?->nama_tenant ?? 'BBLSDM Komdigi Makassar',
            'lowongan' => $pengajuan->lowongan?->judul_lowongan,
            'no_surat' => $pengajuan->no_surat,
            'surat_tersedia' => $pengajuan->suratBalasanTersedia(),
            'catatan' => in_array($pengajuan->status, ['revised', 'rejected'], true) ? $pengajuan->admin_note : null,
        ];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->preferenceType(),
            'pengajuan_id' => $this->isi['pengajuan_id'],
            'status' => $this->isi['status'],
            'title' => self::STATUS[$this->isi['status']][0],
            'body' => $this->isi['kantor'] . ($this->isi['catatan'] ? ": {$this->isi['catatan']}" : ''),
            'message' => self::STATUS[$this->isi['status']][0] . " · {$this->isi['kantor']}",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        [$judul, $pembuka, $tombol] = self::STATUS[$this->isi['status']];

        $mail = (new MailMessage)
            ->subject($judul)
            ->greeting('Halo, ' . $notifiable->name)
            ->line("{$pembuka} {$this->isi['kantor']}.");

        $labelCatatan = $this->isi['status'] === 'rejected' ? 'Alasan' : 'Catatan';
        foreach (['Lowongan' => 'lowongan', 'Nomor surat' => 'no_surat', $labelCatatan => 'catatan'] as $label => $kunci) {
            if ($this->isi[$kunci]) {
                $mail->line("{$label}: {$this->isi[$kunci]}");
            }
        }

        if ($this->isi['surat_tersedia'] ?? false) {
            $mail->line('Surat balasan bisa diunduh di halaman pengajuan.');
        }

        return $mail->action($tombol, route('institusi.pengajuan.show', $this->isi['pengajuan_id']));
    }
}
