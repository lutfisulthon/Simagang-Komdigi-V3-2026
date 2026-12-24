<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    use \App\Models\Concerns\BelongsToTenant, \App\Models\Concerns\TenantScoped;

    /** Tanpa induk: tenant_id diambil dari tenant user yang login (lihat BelongsToTenant). */
    public function tenantParents(): array
    {
        return [];
    }

    protected $fillable = ['name'];

    /** Lowongan menyimpan salinan nama tim di kolom divisi (tanpa foreign key), jadi disamakan di sini. */
    protected static function booted(): void
    {
        $lowongan = fn (Team $team) => Lowongan::withoutGlobalScope(Scopes\TenantScope::class)->where('team_id', $team->id);

        static::updated(function (Team $team) use ($lowongan) {
            if ($team->wasChanged('name')) {
                $lowongan($team)->update(['divisi' => $team->name]);
            }
        });

        static::deleted(fn (Team $team) => $lowongan($team)->update(['team_id' => null]));
    }

    public function mentors()
    {
        return $this->hasMany(Mentor::class);
    }

    public function interns()
    {
        return $this->hasMany(Intern::class);
    }
}
