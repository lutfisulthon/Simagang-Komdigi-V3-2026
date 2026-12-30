<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pengajuan extends Model
{
    use \App\Models\Concerns\BelongsToTenant;
    use \App\Models\Concerns\TenantScoped;

    /** Induk untuk mewarisi tenant_id, dicoba berurutan (lihat BelongsToTenant). */
    public function tenantParents(): array
    {
        return ['lowongan'];
    }

    use HasFactory;
    protected $fillable = [
        'institusi_id',
        'surat_path',
        'status',
        'admin_note',
        'nomor_surat_balasan',
        'start_date',
        'end_date',
        'keperluan',
        'no_surat',
        'tujuan_surat',
        'soft_skill',
        'hard_skill',
        'lowongan_id',
        'izin_data_at',
        'izin_data_versi',
    ];

    /** Surat balasan bisa dibuka: sudah disetujui, dan untuk kantor selain BBLSDM suratnya sudah diatur dan bernomor. */
    public function suratBalasanTersedia(): bool
    {
        if ($this->status !== 'approved') {
            return false;
        }

        $kantor = $this->tenant;

        return ! $kantor || $kantor->kode === Tenant::KODE_PUSAT
            || ($kantor->suratBalasanSiap() && filled($this->nomor_surat_balasan));
    }

    public function details()
    {
        return $this->hasMany(PengajuanDetail::class);
    }

    public function institusi()
    {
        return $this->belongsTo(Institusi::class);
    }

    public function lowongan()
    {
        return $this->belongsTo(Lowongan::class);
    }
}
