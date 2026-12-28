<?php

namespace App\Services;

use App\Models\Pengajuan;
use App\Models\Tenant;
use App\Notifications\PengajuanReviewedNotification;
use App\Notifications\PengajuanSubmittedNotification;
use Illuminate\Support\Facades\Notification;

/** Kabar pengajuan magang (lonceng dan email). Kegagalan kirim tidak boleh menggagalkan aksi utama. */
class PengajuanNotifier
{
    public function diajukan(Pengajuan $pengajuan): void
    {
        rescue(fn () => Notification::send(Tenant::pengelola($pengajuan->tenant_id), new PengajuanSubmittedNotification($pengajuan)));
    }

    /** Dipanggil setelah status disimpan; status selain diterima/ditolak/perlu perbaikan tidak dikabarkan. */
    public function diputuskan(Pengajuan $pengajuan): void
    {
        if (isset(PengajuanReviewedNotification::STATUS[$pengajuan->status])) {
            rescue(fn () => $pengajuan->institusi?->user?->notify(new PengajuanReviewedNotification($pengajuan)));
        }
    }
}
