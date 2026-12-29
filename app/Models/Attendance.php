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

    /**
     * Kantor yang jam absensi masuknya sudah tutup hari ini, menurut zona masing-masing.
     * Peserta yang belum absen baru disebut "Tidak Hadir" bila kantornya ada di daftar ini.
     *
     * @param  iterable<Intern>  $peserta
     * @return array<int, bool>  tenant_id => sudah tutup
     */
    public static function kantorSudahTutup(iterable $peserta): array
    {
        $kantor = collect($peserta)->pluck('tenant_id')->map(fn ($id) => (int) $id)->unique();
        $zona = Tenant::whereIn('id', $kantor)->pluck('zona_waktu', 'id');
        $selesai = self::jamCheckIn()[1];

        return $kantor->mapWithKeys(fn ($id) => [
            $id => \App\Services\TimeService::nowIn(($zona[$id] ?? null) ?: \App\Services\TimeService::ZONA_BAWAAN)->format('H:i') > $selesai,
        ])->all();
    }

    /**
     * Terapkan filter status ke daftar peserta yang belum absen hari ini. Mereka hanya cocok dengan
     * "Tidak Hadir" (alfa), itu pun setelah jam absensi kantornya tutup.
     */
    public static function saringBelumAbsen(\Illuminate\Support\Collection $peserta, ?string $status): \Illuminate\Support\Collection
    {
        if (blank($status)) {
            return $peserta;
        }

        $tutup = $status === 'alfa' ? self::kantorSudahTutup($peserta) : [];

        return $peserta->filter(fn ($intern) => $tutup[(int) $intern->tenant_id] ?? false)->values();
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