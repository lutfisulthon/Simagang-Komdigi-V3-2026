<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Balai/kantor yang memakai SIMAGANG (multi-tenant).
 */
class Tenant extends Model
{
    use HasFactory;

    /** Zona waktu yang didukung, dipakai untuk absensi & jadwal per tenant. */
    public const ZONA_WAKTU = [
        'Asia/Jakarta'  => 'WIB',
        'Asia/Makassar' => 'WITA',
        'Asia/Jayapura' => 'WIT',
    ];

    protected $fillable = [
        'nama_tenant',
        'kode',
        'logo',
        'alamat',
        'kota_kabupaten',
        'email',
        'nomor_telepon',
        'zona_waktu',
        'is_active',
    ];

    /** Samakan dengan default kolom, agar model baru langsung punya nilai sebelum di-refresh. */
    protected $attributes = [
        'zona_waktu' => 'Asia/Makassar',
        'is_active'  => true,
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Label zona waktu, mis. "WITA". */
    public function getLabelZonaWaktuAttribute(): string
    {
        return self::ZONA_WAKTU[$this->zona_waktu] ?? $this->zona_waktu;
    }
}
