<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\ResetPasswordNotification;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Permission\Traits\HasPermissions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use \App\Models\Concerns\BelongsToTenant;

    /** Tanpa induk: tenant_id diambil dari tenant user yang login (lihat BelongsToTenant). */
    public function tenantParents(): array
    {
        return [];
    }

    /** Akun global (super admin, kampus/sekolah) tidak pernah diberi tenant. */
    protected function resolveTenantId(): ?int
    {
        if (in_array($this->getAttributes()['role'] ?? null, ['super_admin', 'institusi'], true)) {
            return null;
        }

        return $this->tenantIdFromParentOrCurrent();
    }

    /** Apakah kolom lama users.role masih ada (di database live sudah dihapus). */
    private static ?bool $punyaKolomRole = null;

    /**
     * Kode pendaftaran mengisi 'role' lewat forceCreate() untuk menentukan tenant akun. Kolomnya sudah tidak ada
     * di database live, jadi dibuang sebelum INSERT. Dipasang di booted() supaya berjalan setelah BelongsToTenant.
     */
    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (! array_key_exists('role', $user->getAttributes())) {
                return;
            }

            self::$punyaKolomRole ??= \Illuminate\Support\Facades\Schema::hasColumn('users', 'role');

            if (! self::$punyaKolomRole) {
                unset($user->attributes['role']);
            }
        });
    }

    use HasApiTokens, HasRoles, HasPermissions, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function intern()
    {
        return $this->hasOne(Intern::class);
    }

    public function isAdmin()
    {
        return $this->hasAnyRole([
            'super_admin',
            'admin_full',
            'admin_user_manager',
            'admin_data_manager',
        ]);
    }

    public function isSuperAdmin()
    {
        return $this->hasRole('super_admin');
    }

    public function isAdminFull()
    {
        return $this->hasRole('admin_full');
    }

    /** Id kantor pantauan super admin (akun tanpa tenant), disimpan supaya tidak di-query berulang. */
    protected ?int $idPusat = null;

    /**
     * Kantor yang isi workspace-nya boleh dipantau user ini tanpa menjadi anggota:
     * admin untuk BBLSDM, akun industri (yang sudah disetujui) untuk kantornya sendiri, selain itu null.
     */
    public function kantorPantauan(): ?int
    {
        if ($this->isSuperAdmin() || $this->isAdminFull()) {
            return $this->tenant_id ?? ($this->idPusat ??= Tenant::pusat()?->id);
        }

        if ($this->isIndustri() && $this->industri?->sudahDisetujui() && ! $this->industri->dinonaktifkan()) {
            return $this->tenant_id;
        }

        return null;
    }

    /** Akun ini terkunci karena kantornya (atau akun mitranya sendiri) dinonaktifkan admin. */
    public function kantorDinonaktifkan(): bool
    {
        if ($this->isAdmin()) {
            return false;
        }

        if ($this->isIndustri() || $this->isInstitusi()) {
            return (bool) \App\Services\MitraVerifikasiService::mitraMilik($this)?->dinonaktifkan();
        }

        return $this->tenant_id !== null && (bool) Tenant::find($this->tenant_id)?->dinonaktifkan();
    }

    public function isAdminUserManager()
    {
        return $this->hasRole('admin_user_manager');
    }

    public function isAdminDataManager()
    {
        return $this->hasRole('admin_data_manager');
    }

    public function isIntern()
    {
        return $this->hasRole('intern');
    }

    /** Kolom users.role sudah dihapus; role kini dari Spatie (model_has_roles). */
    public function getRoleAttribute(): ?string
    {
        return $this->getRoleNames()->first(); // ponytail: 1 user = 1 role; kalau multi-role, ganti pemanggil ke hasRole()
    }

    public function isMentor()
    {
        return $this->hasRole('mentor');
    }

    public function isInstitusi()
    {
        return $this->hasRole('institusi');
    }

    public function isIndustri()
    {
        return $this->hasRole('industri');
    }
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  
    public function mentor()
    {
        return $this->hasOne(Mentor::class);
    }

    public function institusi()
    {
        return $this->hasOne(Institusi::class);
    }

    public function industri()
    {
        return $this->hasOne(Industri::class);
    }

    /** Token perangkat FCM untuk push notification aplikasi mobile. */
    public function fcmTokens()
    {
        return $this->hasMany(FcmToken::class);
    }
}
