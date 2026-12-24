<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lowongan extends Model
{
    use \App\Models\Concerns\BelongsToTenant, \App\Models\Concerns\TenantScoped;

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

    /**
     * Halaman publik menampilkan lowongan semua balai, juga saat pengunjung sedang login
     * sebagai pengguna salah satu balai: lepas penyaring tenant, termasuk untuk data industrinya.
     */
    public function scopeSemuaBalai($query)
    {
        return $query->withoutGlobalScope(\App\Models\Scopes\TenantScope::class)
            ->with(['industri' => fn ($q) => $q->withoutGlobalScope(\App\Models\Scopes\TenantScope::class)]);
    }

    /** Tanpa lowongan milik kantor yang dinonaktifkan admin (halaman publik dan kampus). */
    public function scopeDariKantorAktif($query)
    {
        return $query->whereNotIn($this->qualifyColumn('industri_id'), Industri::withoutGlobalScope(\App\Models\Scopes\TenantScope::class)
            ->where('is_active', false)->select('id'));
    }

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