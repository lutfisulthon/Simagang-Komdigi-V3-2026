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

    /** Tenant yang dipaksa sementara lewat runAs() (seeder, perintah terjadwal). */
    protected static ?int $forcedId = null;

    /**
     * ID tenant yang sedang aktif: tenant yang dipaksa, atau tenant user yang login.
     * NULL berarti konteks global (super admin, akun kampus, atau tanpa login).
     */
    public static function currentId(): ?int
    {
        if (static::$forcedId !== null) {
            return static::$forcedId;
        }

        return auth()->check() ? auth()->user()->tenant_id : null;
    }

    /** Jalankan $callback seolah-olah berada di tenant $tenantId, lalu kembalikan seperti semula. */
    public static function runAs(Tenant|int $tenant, callable $callback): mixed
    {
        $previous = static::$forcedId;
        static::$forcedId = $tenant instanceof Tenant ? $tenant->id : $tenant;

        try {
            return $callback();
        } finally {
            static::$forcedId = $previous;
        }
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // ── Relasi: data milik tenant ini ──
    public function users()                  { return $this->hasMany(User::class); }
    public function teams()                  { return $this->hasMany(Team::class); }
    public function mentors()                { return $this->hasMany(Mentor::class); }
    public function interns()                { return $this->hasMany(Intern::class); }
    public function industris()              { return $this->hasMany(Industri::class); }
    public function lowongans()              { return $this->hasMany(Lowongan::class); }
    public function pengajuans()             { return $this->hasMany(Pengajuan::class); }
    public function workspaces()             { return $this->hasMany(Workspace::class); }
    public function sharingSessions()        { return $this->hasMany(SharingSession::class); }
    public function activityPosts()          { return $this->hasMany(ActivityPost::class); }
    public function publicChatMessages()     { return $this->hasMany(PublicChatMessage::class); }
    public function attendances()            { return $this->hasMany(Attendance::class); }
    public function logbooks()               { return $this->hasMany(Logbook::class); }
    public function certificates()           { return $this->hasMany(Certificate::class); }
    public function finalReports()           { return $this->hasMany(FinalReport::class); }
    public function microSkillSubmissions()  { return $this->hasMany(MicroSkillSubmission::class); }
    public function channels()               { return $this->hasMany(Channel::class); }
    public function tasks()                  { return $this->hasMany(Task::class); }

    /** Label zona waktu, mis. "WITA". */
    public function getLabelZonaWaktuAttribute(): string
    {
        return self::ZONA_WAKTU[$this->zona_waktu] ?? $this->zona_waktu;
    }
}
