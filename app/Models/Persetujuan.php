<?php

namespace App\Models;

use App\Services\MitraVerifikasiService;
use Illuminate\Database\Eloquent\Model;

/** Persetujuan penggunaan data dan NDA oleh satu akun. Hanya ditambah, tidak pernah diubah. */
class Persetujuan extends Model
{
    public const PESAN = 'Setujui penggunaan data dan NDA terlebih dahulu.';

    public $timestamps = false;

    protected $fillable = ['user_id', 'jenis', 'versi', 'teks', 'disetujui_at'];

    protected $casts = ['disetujui_at' => 'datetime'];

    /**
     * Dokumen versi terbaru yang belum disetujui akun ini (jenis => isi). Kosong = boleh memakai semua menu.
     * Mitra baru diminta setelah akunnya disetujui admin; admin dan mentor tidak diminta.
     */
    public static function kurang(User $user): array
    {
        $dokumen = config('persetujuan.wajib') ? config('persetujuan.dokumen.' . $user->role, []) : [];

        if (! $dokumen) {
            return [];
        }

        if (($user->isIndustri() || $user->isInstitusi()) && ! MitraVerifikasiService::mitraMilik($user)?->sudahDisetujui()) {
            return [];
        }

        $sudah = self::where('user_id', $user->id)->where('versi', config('persetujuan.versi'))->pluck('jenis')->all();

        return array_diff_key($dokumen, array_flip($sudah));
    }

    /** @param array<string, array> $dokumen hasil kurang() */
    public static function catat(User $user, array $dokumen): void
    {
        foreach ($dokumen as $jenis => $isi) {
            self::firstOrCreate(
                ['user_id' => $user->id, 'jenis' => $jenis, 'versi' => config('persetujuan.versi')],
                ['teks' => implode("\n", [$isi['judul'], ...$isi['poin'], $isi['pernyataan']]), 'disetujui_at' => now()],
            );
        }
    }
}
