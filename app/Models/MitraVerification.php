<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Riwayat verifikasi akun mitra: pengajuan dan keputusan admin. Hanya ditambah, tidak pernah diubah. */
class MitraVerification extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['event', 'actor_id', 'actor_name', 'note', 'checks'];

    protected $casts = ['checks' => 'array'];

    public function mitra()
    {
        return $this->morphTo();
    }
}
