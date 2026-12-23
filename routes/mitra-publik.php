<?php

/*
| Mitra publik: kantor/industri yang sudah bergabung tampil di landing page, halaman daftar, dan halaman profil publik.
| Hanya membaca data (tanpa tulis). Dimuat dari routes/web.php.
|
| Catatan untuk branch multi-tenant: model Industri dan Lowongan di sana memakai TenantScoped. Halaman ini publik dan
| harus melihat semua kantor, jadi grup route di bawah perlu middleware tanpa-penyaring-tenant (sama seperti beranda
| dan daftar lowongan), atau query memakai Lowongan::semuaBalai() / withoutGlobalScope.
*/

use App\Support\MitraPublik;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/mitra', function () {
    $tab = request('tab') === 'pendidikan' ? 'pendidikan' : 'industri';
    $q = trim((string) request('q', ''));
    $bidang = (string) request('bidang', '');
    $kota = (string) request('kota', '');

    $semua = MitraPublik::industri()->orderBy('nama_industri')->get();
    $industri = $semua
        ->when($q !== '', fn ($c) => $c->filter(fn ($i) => Str::contains(Str::lower($i->nama_industri . ' ' . $i->bidang_industri . ' ' . $i->kota_kabupaten), Str::lower($q))))
        ->when($bidang !== '', fn ($c) => $c->where('bidang_industri', $bidang))
        ->when($kota !== '', fn ($c) => $c->where('kota_kabupaten', $kota))
        ->values();

    return view('mitra-publik.index', [
        'tab' => $tab, 'q' => $q, 'bidang' => $bidang, 'kota' => $kota,
        'industri' => $industri,
        'opsiBidang' => $semua->pluck('bidang_industri')->filter()->unique()->sort()->values(),
        'opsiKota' => $semua->pluck('kota_kabupaten')->filter()->unique()->sort()->values(),
        'logo' => MitraPublik::logoPendidikan(),
        'ringkasan' => MitraPublik::ringkasan(),
    ]);
})->name('mitra.index');

Route::get('/mitra/{id}/{slug?}', function (int $id) {
    $industri = MitraPublik::industri()->whereKey($id)->firstOrFail();
    $lowongan = MitraPublik::lowonganPublik()->where('industri_id', $industri->id)
        ->orderByRaw("status = 'dibuka' desc")->latest()->get();

    return view('mitra-publik.show', [
        'industri' => $industri,
        'lowongan' => $lowongan,
        'dibuka' => $lowongan->where('status', 'dibuka'),
        'lainnya' => MitraPublik::industri()->whereKeyNot($industri->id)->orderByDesc('lowongan_dibuka')->limit(3)->get(),
    ]);
})->whereNumber('id')->name('mitra.profil');
