<?php

namespace App\Models\Concerns;

use App\Models\MitraVerification;
use App\Models\User;

/**
 * Untuk akun mitra (Industri, Institusi) yang harus disetujui admin sebelum memakai menu utama.
 * Status hanya diubah lewat App\Services\MitraVerifikasiService. Kelas pemakai wajib punya profileCompletion().
 */
trait PerluVerifikasi
{
    public static function bootPerluVerifikasi(): void
    {
        static::deleted(fn ($mitra) => $mitra->riwayatVerifikasi()->delete());
    }

    public function initializePerluVerifikasi(): void
    {
        // Samakan dengan default kolom, supaya model baru langsung punya status sebelum di-refresh.
        $this->attributes += ['status' => 'draf'];
        $this->mergeCasts(['submitted_at' => 'datetime', 'reviewed_at' => 'datetime']);
    }

    public function riwayatVerifikasi()
    {
        return $this->morphMany(MitraVerification::class, 'mitra')->orderBy('id');
    }

    public function peninjau()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function sudahDisetujui(): bool
    {
        return $this->status === 'disetujui';
    }

    /** Dinonaktifkan admin lewat menu Mitra. */
    public function dinonaktifkan(): bool
    {
        return $this->is_active !== null && ! $this->is_active;
    }

    /** @param  array<string, string>  $fields  kolom => label */
    protected function hitungKelengkapan(array $fields): array
    {
        $missing = array_values(array_filter($fields, fn ($label, $field) => blank($this->{$field}), ARRAY_FILTER_USE_BOTH));

        return [
            'percent' => (int) floor((count($fields) - count($missing)) / count($fields) * 100),
            'missing' => $missing,
        ];
    }
}
