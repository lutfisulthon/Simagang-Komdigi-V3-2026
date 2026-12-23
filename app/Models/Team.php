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

    public function mentors()
    {
        return $this->hasMany(Mentor::class);
    }

    public function interns()
    {
        return $this->hasMany(Intern::class);
    }
}
