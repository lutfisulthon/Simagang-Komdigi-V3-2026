<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    /** Jam mulai check out, menurut zona waktu kantor. */
    public const MULAI_CHECK_OUT = '16:00';

    /** Jam buka dan tutup absensi masuk, menurut zona waktu kantor: ['08:00', '12:00']. */
    public static function jamCheckIn(): array
    {
        return [env('ATTENDANCE_CHECKIN_START', '08:00'), env('ATTENDANCE_CHECKIN_END', '12:00')];
    }

    /** Posisi jam sekarang terhadap jam absensi masuk: 'belum', 'buka', atau 'tutup'. */
    public static function statusCheckIn(): string
    {
        [$mulai, $selesai] = self::jamCheckIn();
        $jam = \App\Services\TimeService::now()->format('H:i');

        return $jam < $mulai ? 'belum' : ($jam > $selesai ? 'tutup' : 'buka');
    }

    /** Mis. "08:00 - 12:00 WITA". */
    public static function labelJamCheckIn(): string
    {
        return implode(' - ', self::jamCheckIn()) . ' ' . \App\Services\TimeService::label();
    }

    use \App\Models\Concerns\BelongsToTenant, \App\Models\Concerns\TenantScoped;

    /** Induk untuk mewarisi tenant_id, dicoba berurutan (lihat BelongsToTenant). */
    public function tenantParents(): array
    {
        return ['intern'];
    }

    use HasFactory;

    protected $fillable = [
        'intern_id',
        'date',
        'status',
        'check_in',
        'check_out',
        'photo_path',
        'photo_checkout',
        'note',
        'document_path',
        'document_status',
        'admin_note',
    ];

    protected $casts = [
        'date' => 'date',
        'check_in' => 'datetime',
        'check_out' => 'datetime',
    ];

    public function intern()
    {
        return $this->belongsTo(Intern::class);
    }
}