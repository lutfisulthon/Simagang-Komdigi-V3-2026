<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Institusi extends Model
{
    use HasFactory, \App\Models\Concerns\PerluVerifikasi;

    /** Kolom wajib sebelum mengajukan verifikasi, beserta label tampilannya. */
    public const PROFILE_FIELDS = [
        'nama_institusi' => 'Nama institusi',
        'jenis_institusi' => 'Jenis institusi',
        'nomor_identitas' => 'NPSN / Kode PT',
        'no_hp' => 'Nomor telepon',
    ];

    /** @return array{percent:int, missing:array<int,string>} */
    public function profileCompletion(): array
    {
        return $this->hitungKelengkapan(self::PROFILE_FIELDS);
    }

    protected $table = 'institusis';

    protected $fillable = [
        'user_id',
        'nama_institusi',
        'jenis_institusi',
        'nomor_identitas',
        'no_hp',
        'fakultas',
        'departemen',
        'is_active',
    ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pengajuans()
    {
        return $this->hasMany(Pengajuan::class);
    }

    public function interns()
    {
        return $this->hasMany(Intern::class);
    }
} 