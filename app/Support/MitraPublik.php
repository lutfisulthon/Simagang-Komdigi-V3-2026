<?php

namespace App\Support;

use App\Models\Industri;
use App\Models\Lowongan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Mitra publik: siapa yang tampil, logo, inisial, dan tautan profil.
 * Dipakai oleh routes/mitra-publik.php dan resources/views/mitra-publik/*.
 */
class MitraPublik
{
    public const JENIS = ['pemerintah' => 'Instansi Pemerintah', 'swasta' => 'Swasta', 'bumn' => 'BUMN', 'bumd' => 'BUMD'];

    /** Lowongan yang boleh tampil ke publik. */
    public static function lowonganPublik()
    {
        return Lowongan::query()->where('status_verifikasi', 'disetujui');
    }

    /**
     * Mitra yang tampil ke publik: akun yang sudah disetujui admin, ditambah mitra lama yang lowongannya sudah
     * terverifikasi (data lama banyak berstatus 'pending' hanya karena nilai bawaan kolom). Akun baru yang belum
     * disetujui dan belum punya lowongan terverifikasi tidak tampil.
     */
    public static function industri()
    {
        return Industri::query()
            ->where(fn ($q) => $q->where('status', 'disetujui')
                ->orWhere(fn ($q) => $q->where('status', '!=', 'ditolak')
                    ->whereHas('lowongans', fn ($l) => $l->where('status_verifikasi', 'disetujui'))))
            ->withCount(['lowongans as lowongan_dibuka' => fn ($l) => $l->where('status_verifikasi', 'disetujui')->where('status', 'dibuka')]);
    }

    /** Penyaring halaman daftar lowongan: kata kunci, perusahaan, divisi, dan urutan. Dipanggil dari route daftar_lowongan. */
    public static function saringLowongan($query)
    {
        $q = trim((string) request('search', ''));

        return $query
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('judul_lowongan', 'like', "%{$q}%")
                ->orWhere('posisi_magang', 'like', "%{$q}%")
                ->orWhere('divisi', 'like', "%{$q}%")))
            ->when(request()->filled('perusahaan'), fn ($w) => $w->where('industri_id', (int) request('perusahaan')))
            ->when(request()->filled('divisi'), fn ($w) => $w->where('divisi', request('divisi')))
            ->when(request('sort') === 'kuota', fn ($w) => $w->orderByDesc('kuota_peserta'));
    }

    /** Logo mitra pendidikan (folder storage/app/public/partners), sama seperti section Mitra lama. */
    public static function logoPendidikan()
    {
        return collect(Storage::disk('public')->files('partners'))
            ->filter(fn ($p) => preg_match('/\.(png|jpe?g|gif|svg|webp)$/i', $p))
            ->map(fn ($p) => asset('storage/' . str_replace('%2F', '/', rawurlencode($p))))
            ->values();
    }

    public static function logo(Industri $i): ?string
    {
        return $i->logo_industri ? asset('storage/' . $i->logo_industri) : null;
    }

    public static function inisial(string $nama): string
    {
        $kata = collect(preg_split('/\s+/', trim(preg_replace('/^(PT|CV|UD|PD|Perum|Persero)\.?\s+/i', '', $nama))))->filter();
        return Str::upper($kata->take(2)->map(fn ($k) => Str::substr($k, 0, 1))->implode('')) ?: 'M';
    }

    public static function url(Industri $i): string
    {
        return route('mitra.profil', [$i->id, Str::slug($i->nama_industri) ?: 'mitra']);
    }

    /** Data section Mitra di landing page. */
    public static function landing(): array
    {
        return [
            'industri' => self::industri()->orderByDesc('lowongan_dibuka')->orderBy('nama_industri')->limit(6)->get(),
            'logo' => self::logoPendidikan(),
            'ringkasan' => self::ringkasan(),
        ];
    }

    public static function ringkasan(): array
    {
        return [
            'industri' => self::industri()->count(),
            'pendidikan' => self::logoPendidikan()->count(),
            'lowongan' => self::lowonganPublik()->where('status', 'dibuka')->count(),
        ];
    }
}
