<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Intern extends Model
{
    use \App\Models\Concerns\BelongsToTenant, \App\Models\Concerns\TenantScoped;

    /** Induk untuk mewarisi tenant_id, dicoba berurutan (lihat BelongsToTenant). */
    public function tenantParents(): array
    {
        return ['team', 'mentor', 'user'];
    }

    use HasFactory;

    protected $fillable = [
        'user_id',
        'has_agreed_data_consent',
        'gender',
        'education_level',
        'major',
        'phone',
        'institution',
        'purpose',
        'mentor_id',
        // 'team',
        'start_date',
        'end_date',
        'photo_path',
        'is_active',
        'team_id',
        'pengajuan_detail_id',
        'soft_skill',
        'hard_skill',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
        'has_agreed_data_consent' => 'boolean',
    ];

    /**
     * Peserta kantor yang sedang ditampilkan di halaman admin.
     * Untuk BBLSDM: yang didaftarkan manual, yang pengajuannya sudah terhapus, atau yang
     * diterima lewat lowongan BBLSDM. Kantor lain cukup disaring TenantScope.
     */
    public function scopePesertaKantorIni($query)
    {
        $kantor = Tenant::scopeId();

        if (Tenant::semuaKantor() || ($kantor !== null && $kantor !== Tenant::pusat()?->id)) {
            return $query;
        }

        $industri = Tenant::industriPusat();

        return $query->where(fn ($q) => $q
            ->whereNull('pengajuan_detail_id')
            ->orWhereDoesntHave('pengajuanDetail')
            ->when($industri, fn ($w) => $w->orWhereHas('pengajuanDetail.pengajuan.lowongan',
                fn ($l) => $l->where('industri_id', $industri->id))));
    }

    public function getNameAttribute($value)
    {
        if (!empty($value)) {
            return $value;
        }
        return $this->user ? $this->user->name : 'Tanpa Nama';
    }

    /**
     * Gabungkan query DB::table('interns') dengan pengajuan asalnya lewat pengajuan_detail_id.
     * Email akun boleh berbeda dari email di pengajuan; pencocokan email hanya untuk data lama tanpa tautan.
     */
    public static function gabungPengajuan(\Illuminate\Database\Query\Builder $query): void
    {
        $query->join('users', 'users.id', '=', 'interns.user_id')
            ->join('pengajuan_details', fn ($join) => $join
                ->on('pengajuan_details.id', '=', 'interns.pengajuan_detail_id')
                ->orOn(fn ($lama) => $lama
                    ->whereNull('interns.pengajuan_detail_id')
                    ->on('pengajuan_details.email', '=', 'users.email')));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function logbooks()
    {
        return $this->hasMany(Logbook::class);
    }

    public function finalReport()
    {
        return $this->hasOne(FinalReport::class);
    }

    public function mentor()
    {
        return $this->belongsTo(Mentor::class);
    }

    public function microSkills()
    {
        return $this->hasMany(MicroSkillSubmission::class);
    }

    public function certificate()
    {
        return $this->hasOne(Certificate::class);
    }

    public function finalReports()
    {
        return $this->hasMany(FinalReport::class, 'intern_id');
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }
    
    public function pengajuanDetail()
    {
        return $this->belongsTo(PengajuanDetail::class);
    }

    public function teamRelation()
    {
        return $this->belongsTo(Team::class, 'team_id');
    }
    
}