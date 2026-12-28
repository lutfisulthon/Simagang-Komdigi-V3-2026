<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\FinalReport;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Tenant;
use App\Notifications\CertificateIssuedNotification;
use App\Notifications\LowonganReviewedNotification;
use App\Notifications\PengajuanReviewedNotification;
use App\Notifications\PengajuanSubmittedNotification;
use App\Notifications\ReportReviewedNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Kabar proses magang (lonceng dan email): pengajuan, lowongan, laporan akhir, dan sertifikat.
 * Dipanggil setelah datanya tersimpan. Kegagalan kirim tidak boleh menggagalkan aksi utama.
 */
class MagangNotifier
{
    public function diajukan(Pengajuan $pengajuan): void
    {
        rescue(fn () => Notification::send(Tenant::pengelola($pengajuan->tenant_id), new PengajuanSubmittedNotification($pengajuan)));
    }

    /** Status selain diterima/ditolak/perlu perbaikan tidak dikabarkan. */
    public function diputuskan(Pengajuan $pengajuan): void
    {
        if (isset(PengajuanReviewedNotification::STATUS[$pengajuan->status])) {
            rescue(fn () => $pengajuan->institusi?->user?->notify(new PengajuanReviewedNotification($pengajuan)));
        }
    }

    /** Ke akun industri. Lowongan BBLSDM sendiri tidak lewat verifikasi, jadi tidak dikabarkan. */
    public function lowonganDiverifikasi(Lowongan $lowongan): void
    {
        if ($lowongan->wasChanged('status_verifikasi') && $lowongan->industri_id !== Tenant::industriPusat()?->id) {
            rescue(fn () => $lowongan->industri?->user?->notify(new LowonganReviewedNotification($lowongan)));
        }
    }

    /** Ke peserta. Menyimpan ulang tanpa perubahan tidak mengirim kabar kedua. */
    public function laporanDiperiksa(FinalReport $laporan): void
    {
        if ($laporan->wasChanged(['status', 'needs_revision', 'score', 'admin_note'])) {
            rescue(fn () => $laporan->intern?->user?->notify(new ReportReviewedNotification($laporan)));
        }
    }

    /**
     * Ke peserta, sekali saja, begitu sertifikatnya benar-benar bisa diunduh: tanggal terbit sudah tiba dan
     * berkas sertifikat kantornya lengkap. Yang belum bisa diunduh dikabarkan nanti oleh certificate:notify-issued.
     */
    public function sertifikatTerbit(Certificate $sertifikat): bool
    {
        $kantor = Tenant::find($sertifikat->tenant_id);

        if ($sertifikat->issue_date->copy()->startOfDay()->isFuture()
            || ($kantor && $kantor->kode !== Tenant::KODE_PUSAT && ! $kantor->sertifikatSiap())) {
            return false;
        }

        // Ditandai dulu, supaya dua proses yang bersamaan tidak mengirim dua kali.
        if (! Certificate::whereKey($sertifikat->id)->whereNull('notified_at')->update(['notified_at' => now()])) {
            return false;
        }

        rescue(fn () => $sertifikat->intern?->user?->notify(new CertificateIssuedNotification($sertifikat)));

        return true;
    }
}
