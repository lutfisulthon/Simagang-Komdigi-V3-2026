<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lowongan extends Model
{
    use \App\Models\Concerns\BelongsToTenant;

    /** Induk untuk mewarisi tenant_id, dicoba berurutan (lihat BelongsToTenant). */
    public function tenantParents(): array
    {
        return ['industri', 'team'];
    }

    protected $fillable = [
        'industri_id',
        'team_id',
        'judul_lowongan',
        'posisi_magang',
        'divisi',
        'deskripsi_pekerjaan',
        'requirements',
        'fasilitas',
        'kuota_peserta',
        'durasi_magang',
        'status',
        'status_verifikasi',
    ];

    public function industri()
    {
        return $this->belongsTo(Industri::class);
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function pengajuans()
    {
        return $this->hasMany(Pengajuan::class);
    }

}