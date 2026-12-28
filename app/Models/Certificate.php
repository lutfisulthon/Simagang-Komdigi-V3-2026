<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    use \App\Models\Concerns\BelongsToTenant, \App\Models\Concerns\TenantScoped;

    /** Induk untuk mewarisi tenant_id, dicoba berurutan (lihat BelongsToTenant). */
    public function tenantParents(): array
    {
        return ['intern'];
    }

    use HasFactory;

    protected $fillable = [
        'intern_id',
        'certificate_number',
        'issue_date',
    ];

    protected $casts = [
        'notified_at' => 'datetime',
        'issue_date' => 'date', // PENTING untuk translatedFormat()
    ];

    /**
     * Sertifikat milik satu intern
     */
    public function intern()
    {
        return $this->belongsTo(Intern::class);
    }

    /**
     * Sertifikat punya satu nilai
     */
    public function score()
    {
        return $this->hasOne(CertificateScore::class);
    }

    /** Nomor berikutnya. Nomor unik untuk semua kantor, jadi dihitung tanpa penyaring kantor. */
    public static function nomorBaru(): string
    {
        $semua = fn () => static::withoutGlobalScope(Scopes\TenantScope::class);

        for ($urut = $semua()->count() + 1; ; $urut++) {
            $nomor = 'CERT-' . date('Y') . '-' . str_pad($urut, 4, '0', STR_PAD_LEFT);

            if (! $semua()->where('certificate_number', $nomor)->exists()) {
                return $nomor;
            }
        }
    }
}
