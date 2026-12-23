<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Industri extends Model
{
    use \App\Models\Concerns\BelongsToTenant, \App\Models\Concerns\TenantScoped;

    /** Induk untuk mewarisi tenant_id, dicoba berurutan (lihat BelongsToTenant). */
    public function tenantParents(): array
    {
        return ['user'];
    }

    use HasFactory;
    protected $fillable = [
        'user_id',
        'nama_industri',
        'logo_industri',
        'bidang_industri',
        'deskripsi_industri',
        'alamat_industri',
        'kota_kabupaten',
        'email_industri',
        'nomor_telepon_industri',
        'nib',
        'status',
        'jenis_lembaga',
        'is_active',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lowongans()
    {
        return $this->hasMany(Lowongan::class);
    }

    /** Kolom profil yang dihitung untuk kelengkapan, beserta label tampilannya. */
    public const PROFILE_FIELDS = [
        'nama_industri' => 'Nama perusahaan',
        'jenis_lembaga' => 'Jenis lembaga',
        'bidang_industri' => 'Bidang usaha',
        'logo_industri' => 'Logo',
        'deskripsi_industri' => 'Deskripsi',
        'alamat_industri' => 'Alamat',
        'kota_kabupaten' => 'Kota/kabupaten',
        'email_industri' => 'Email',
        'nomor_telepon_industri' => 'Nomor telepon',
        'nib' => 'NIB',
    ];

    /**
     * Kelengkapan profil: persentase dan daftar label kolom yang masih kosong.
     * Dipakai dashboard dan halaman profil supaya angkanya selalu sama.
     *
     * @return array{percent:int, missing:array<int,string>}
     */
    public function profileCompletion(): array
    {
        $missing = [];
        foreach (self::PROFILE_FIELDS as $field => $label) {
            if (blank($this->{$field})) {
                $missing[] = $label;
            }
        }
        $total = count(self::PROFILE_FIELDS);

        return [
            'percent' => (int) round((($total - count($missing)) / $total) * 100),
            'missing' => $missing,
        ];
    }
}
