<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Mentor extends Model
{
    use \App\Models\Concerns\BelongsToTenant, \App\Models\Concerns\TenantScoped;

    /** Induk untuk mewarisi tenant_id, dicoba berurutan (lihat BelongsToTenant). */
    public function tenantParents(): array
    {
        return ['team', 'user'];
    }

    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'position',
        'phone',
        'photo_path',
        'is_active',
        'user_id',
        'team_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function interns()
    {
        return $this->hasMany(Intern::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function team()
    {
        return $this->belongsTo(Team::class);
    }
    
}
