<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Daftar provinsi dan kota/kabupaten Indonesia (Kepmendagri 2025),
 * dari public/data/wilayah-indonesia.json. File yang sama dipakai dropdown di browser.
 */
class Wilayah
{
    private static ?Collection $provinsi = null;

    /** @return Collection<int, array{nama: string, zona: string, kota: array<int, string>}> */
    public static function provinsi(): Collection
    {
        return static::$provinsi ??= collect(
            json_decode(file_get_contents(public_path('data/wilayah-indonesia.json')), true)['provinsi']
        );
    }

    /** @return array<int, string> */
    public static function kotaDi(?string $provinsi): array
    {
        return static::provinsi()->firstWhere('nama', $provinsi)['kota'] ?? [];
    }

    /** Nama kota untuk surat dan sertifikat: "Kota Administrasi Jakarta Selatan" menjadi "Jakarta Selatan". */
    public static function namaKota(?string $kota): string
    {
        return trim(preg_replace('/^(kota|kabupaten|kab\.?)\s+(administrasi\s+)?/i', '', trim((string) $kota)));
    }

    /** Aturan validasi: provinsi harus ada di daftar. */
    public static function aturanProvinsi(): array
    {
        return ['required', Rule::in(static::provinsi()->pluck('nama')->all())];
    }

    /** Aturan validasi: kota/kabupaten harus ada di provinsi yang dipilih. */
    public static function aturanKota(?string $provinsi): array
    {
        return ['required', 'string', 'max:255', Rule::in(static::kotaDi($provinsi))];
    }
}
