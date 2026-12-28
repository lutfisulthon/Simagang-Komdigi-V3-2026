<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Kantor yang memakai SIMAGANG (multi-tenant).
 *
 * - Tenant pusat: BBLSDM Komdigi Makassar, pengelola platform. Hanya di sini ada admin
 *   (super_admin, admin_full, admin_*), dan admin itu melihat data semua kantor.
 * - Tenant lain: kantor yang mendaftar sendiri sebagai akun INDUSTRI dari landing page.
 *   Akun industri itulah admin kantornya; tenant dibuat otomatis lewat untukIndustri().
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

    /** Kode tenant pusat (pengelola platform). */
    public const KODE_PUSAT = 'bblsdm-makassar';

    /** Role pengelola platform: hanya ada di tenant pusat dan tidak dibatasi penyaring tenant. */
    public const ROLE_PLATFORM = ['super_admin', 'admin_full', 'admin_user_manager', 'admin_data_manager'];

    protected $fillable = [
        'nama_tenant',
        'kode',
        'industri_id',
        'logo',
        'alamat',
        'kota_kabupaten',
        'email',
        'nomor_telepon',
        'zona_waktu',
        'sertifikat_jenis',
        'sertifikat_template',
        'sertifikat_ttd',
        'sertifikat_nama_ttd',
        'sertifikat_jabatan_ttd',
        'surat_ttd',
        'surat_nama_ttd',
        'surat_jabatan_ttd',
        'is_active',
    ];

    /** Samakan dengan default kolom, agar model baru langsung punya nilai sebelum di-refresh. */
    protected $attributes = [
        'zona_waktu' => 'Asia/Makassar',
        'sertifikat_jenis' => 'bawaan',
        'is_active'  => true,
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'alfa_sampai' => 'date',
    ];

    /** Sedang di halaman publik: penyaring tenant dimatikan (lihat tanpaPenyaring()). */
    protected static bool $tanpaPenyaring = false;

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

    /**
     * ID tenant yang dipakai PENYARING data (TenantScope).
     * NULL (tidak disaring) untuk admin platform, akun global, dan tanpa login.
     * Beda dengan currentId(): admin platform tetap punya tenant (pusat) saat membuat data.
     */
    public static function scopeId(): ?int
    {
        if (static::$tanpaPenyaring) {
            return null;
        }

        if (static::$forcedId !== null) {
            return static::$forcedId;
        }

        $user = auth()->user();

        if (! $user || $user->hasAnyRole(self::ROLE_PLATFORM)) {
            return null;
        }

        return $user->tenant_id;
    }

    /** Benar bila penyaring kantor sedang dimatikan, mis. super admin melihat semua kantor. */
    public static function semuaKantor(): bool
    {
        return static::$tanpaPenyaring;
    }

    /** Tenant pusat (BBLSDM). */
    public static function pusat(): ?self
    {
        return static::where('kode', self::KODE_PUSAT)->first();
    }

    /** Data industri milik BBLSDM (penyelenggara magang di kantor pusat). */
    public static function industriPusat(): ?Industri
    {
        $pusat = static::pusat();
        $semua = fn () => Industri::withoutGlobalScope(Scopes\TenantScope::class);

        return ($pusat?->industri_id ? $semua()->find($pusat->industri_id) : null)
            // Cadangan: tenant pusat belum ditautkan ke data industrinya.
            ?? $semua()->where('nama_industri', $pusat?->nama_tenant ?? 'BBLSDM Komdigi Makassar')->orderBy('id')->first();
    }

    /** Data sertifikat kantor sudah lengkap menurut desain yang dipilih, jadi sertifikat pesertanya bisa dicetak. */
    public function sertifikatSiap(): bool
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        $ada = fn (?string $path) => $path && $disk->exists($path);

        return $ada($this->sertifikat_ttd) && ($this->sertifikat_jenis === 'sendiri'
            ? $ada($this->sertifikat_template)
            : $this->sertifikat_nama_ttd && $this->sertifikat_jabatan_ttd);
    }

    /** Penanda tangan surat balasan sudah lengkap. BBLSDM memakai berkas bawaan, jadi selalu siap. */
    public function suratBalasanSiap(): bool
    {
        return $this->kode === self::KODE_PUSAT
            || ($this->surat_nama_ttd && $this->surat_jabatan_ttd && $this->surat_ttd
                && \Illuminate\Support\Facades\Storage::disk('local')->exists($this->surat_ttd));
    }

    /** Akun industri yang mengelola kantor ini. */
    public function pengurus(): ?User
    {
        $userId = Industri::withoutGlobalScope(Scopes\TenantScope::class)->whereKey($this->industri_id)->value('user_id');

        return $userId ? User::find($userId) : null;
    }

    /**
     * Pengelola kantor yang diberi kabar: admin untuk BBLSDM (juga data tanpa kantor), akun industri untuk kantor lain.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    public static function pengelola(?int $tenantId): \Illuminate\Support\Collection
    {
        $tenant = $tenantId ? static::find($tenantId) : null;

        if ($tenant && $tenant->kode !== self::KODE_PUSAT) {
            return collect([$tenant->pengurus()])->filter()->values();
        }

        return User::role(['super_admin', 'admin_full'])->get()->toBase();
    }

    /**
     * Tenant milik sebuah kantor industri; dibuat bila belum ada.
     * Akun industri dan data industrinya ikut dipindah ke tenant itu.
     */
    public static function untukIndustri(Industri $industri): self
    {
        $tenant = static::where('industri_id', $industri->id)->first();
        $profil = [
            'nama_tenant'    => $industri->nama_industri,
            'logo'           => $industri->logo_industri,
            'alamat'         => $industri->alamat_industri,
            'kota_kabupaten' => $industri->kota_kabupaten,
            'email'          => $industri->email_industri,
            'nomor_telepon'  => $industri->nomor_telepon_industri,
        ];

        if ($tenant) {
            // Profil kantor diubah: samakan identitas tenant (kecuali tenant pusat).
            if ($tenant->kode !== self::KODE_PUSAT) {
                $tenant->update($profil);
            }
        } else {
            $dasar = 'industri-' . (\Illuminate\Support\Str::slug($industri->nama_industri) ?: $industri->id);
            $kode = $dasar;
            for ($i = 2; static::where('kode', $kode)->exists(); $i++) {
                $kode = $dasar . '-' . $i;
            }

            $tenant = static::create($profil + ['kode' => $kode, 'industri_id' => $industri->id]);
        }

        if ($industri->tenant_id !== $tenant->id) {
            $industri->tenant_id = $tenant->id;
            $industri->saveQuietly();
        }

        if ($industri->user_id) {
            User::whereKey($industri->user_id)->update(['tenant_id' => $tenant->id]);
        }

        return $tenant;
    }

    /** Tenant yang sedang aktif (lihat currentId()), atau null. */
    public static function current(): ?self
    {
        $id = static::currentId();

        return $id === null ? null : static::find($id);
    }

    /** Jalankan $callback tanpa penyaring tenant (halaman publik), lalu kembalikan seperti semula. */
    public static function tanpaPenyaring(callable $callback): mixed
    {
        $previous = static::$tanpaPenyaring;
        static::$tanpaPenyaring = true;

        try {
            return $callback();
        } finally {
            static::$tanpaPenyaring = $previous;
        }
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

    /** Dinonaktifkan admin (biasanya lewat menu Mitra). Kantor pusat tidak pernah terkunci. */
    public function dinonaktifkan(): bool
    {
        if ($this->kode === self::KODE_PUSAT) {
            return false;
        }

        return ! $this->is_active
            || (bool) Industri::withoutGlobalScope(Scopes\TenantScope::class)->find($this->industri_id)?->dinonaktifkan();
    }

    /** Kebalikan dinonaktifkan() dalam bentuk query. */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q
            ->where('kode', self::KODE_PUSAT)
            ->orWhere(fn ($w) => $w
                ->where('is_active', true)
                ->whereNotIn('id', Industri::withoutGlobalScope(Scopes\TenantScope::class)
                    ->where('is_active', false)->whereNotNull('tenant_id')->select('tenant_id'))));
    }

    /**
     * Batasi query (Eloquent atau DB::table) ke satu kantor. Data lama tanpa kantor ikut BBLSDM.
     * Dipakai untuk tabel yang tidak disaring TenantScope, mis. workspace dan tugas.
     */
    public static function saringKantor($query, int $kantorId, string $kolom = 'tenant_id')
    {
        return $query->where(fn ($q) => $q
            ->where($kolom, $kantorId)
            ->when($kantorId === static::pusat()?->id, fn ($w) => $w->orWhereNull($kolom)));
    }

    /** Aturan validasi "ada di tabel ini dan milik kantor yang sedang aktif" (aturan exists biasa tidak tersaring). */
    public static function adaDiKantorIni(string $tabel, string $kolom = 'id'): \Illuminate\Validation\Rules\Exists
    {
        $rule = \Illuminate\Validation\Rule::exists($tabel, $kolom);
        $kantorId = static::currentId();

        return $kantorId === null ? $rule : $rule->where('tenant_id', $kantorId);
    }

    /** Data industri yang mewakili kantor ini sebagai penyelenggara lowongan. */
    public function industri()
    {
        return $this->belongsTo(Industri::class);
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
    public function hariLiburs()             { return $this->hasMany(HariLibur::class); }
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
