# Kontrak frontend: approval akun mitra

Versi 1.2, 24 Desember 2026. Frontend dan backend sudah selesai; preview data contoh sudah dihapus. Dokumen ini menjelaskan data yang dikirim backend ke tampilan.

## 1. Ringkasan alur

Semua mitra, baik industri maupun pendidikan (kampus/SMK), wajib disetujui admin sebelum bisa memakai menu utama.

```
Daftar akun → Lengkapi profil (100%) → Ajukan verifikasi → Ditinjau admin → Disetujui
                                                                  └→ Ditolak (+ alasan) → perbaiki → ajukan ulang
```

| Status | Arti | Akses mitra |
|---|---|---|
| `draf` | Akun dibuat, belum mengajukan | Dashboard, profil, status verifikasi |
| `menunggu` | Sudah mengajukan, menunggu admin | Sama seperti draf |
| `ditolak` | Ditolak admin, ada alasan | Sama seperti draf, bisa ajukan ulang |
| `disetujui` | Akun aktif | Semua menu |

Yang bisa menyetujui atau menolak adalah semua admin (`super_admin`, `admin_full`, `admin_user_manager`, `admin_data_manager`), yaitu middleware `admin` yang sudah ada.

Syarat mengajukan:
- kelengkapan profil 100%;
- mitra mencentang pernyataan kebenaran data.

Syarat menolak: alasan wajib diisi, 10–500 karakter.

## 2. Data untuk akun mitra: `$mitraApproval`

Dikirim ke view berikut (view composer atau controller):
- `layouts.partials.industri-nav` dan `layouts.partials.institusi-nav`;
- `industri.dashboard` dan `institusi.dashboard`;
- halaman status (`mitra.verifikasi.show`), dengan nama variabel `$approval`.

Kalau variabel ini tidak dikirim, semua tampilan berperilaku seperti sebelum fitur ini ada.

```php
[
    'status'       => 'draf' | 'menunggu' | 'disetujui' | 'ditolak',
    'locked'       => bool,                    // true bila status != disetujui
    'jenis'        => 'industri' | 'institusi',
    'nama'         => 'PT Bank Digital Nusantara',
    'logo'         => 'https://…/logo.png' | null,
    'kota'         => 'Kota Makassar' | null,
    'pic'          => ['Nama penanggung jawab', 'email@akun'],
    'completion'   => ['percent' => 70, 'missing' => ['Logo', 'Deskripsi', 'NIB']],
    'submitted_at' => ISO-8601 | null,         // waktu pengajuan terakhir
    'reviewed_at'  => ISO-8601 | null,
    'reviewer'     => 'Nama admin' | null,
    'reason'       => 'Alasan penolakan' | null,
    'history'      => [ ['event' => 'dibuat|diajukan|diajukan_ulang|disetujui|ditolak', 'at' => ISO-8601, 'by' => 'Nama', 'note' => ?string], … ],
    'profile_url'  => route('industri.profile.create') | route('institusi.profile.edit'),
    'dashboard_url'=> route('industri.dashboard') | route('institusi.dashboard'),
]
```

- Kelengkapan industri sudah tersedia di `Industri::profileCompletion()`.
- Untuk institusi, field wajibnya: nama institusi, jenis institusi, NPSN/kode PT, dan nomor telepon.
- Langkah pada stepper dihitung di view (`resources/views/mitra/verifikasi/_steps.php`) dari `status` dan `completion`. Backend tidak perlu mengirim data langkah.

## 3. Data untuk admin

### Antrean: `admin.verifikasi-mitra.index`

| Parameter | Nilai |
|---|---|
| `status` | `menunggu` (bawaan), `disetujui`, `ditolak`, `draf`, `semua` |
| `jenis` | `industri`, `institusi`, atau kosong |
| `q` | Cari nama mitra, nama penanggung jawab, atau email |

View `admin.verifikasi-mitra.index` menerima:
- `$rows`: paginator 10 per halaman (dipakai `<x-pager>`). Isi tiap baris sama seperti §2, ditambah `key` (id unik untuk URL, mis. `industri-12`) dan `profil`.
- `$counts`: `['menunggu' => n, 'disetujui' => n, 'ditolak' => n, 'draf' => n, 'semua' => n]`.
- `$status`, `$jenis`, `$q`: filter yang sedang aktif.

Urutan: semua tab dari yang terbaru. Yang menunggu lebih dari 3 hari ditandai, tidak dipaksa naik.

### Detail: `admin.verifikasi-mitra.show/{key}`

- `$row`: sama seperti satu baris antrean. `profil` berisi pasangan label → nilai (urutan dipertahankan), misalnya `['Jenis lembaga' => 'Swasta', 'NIB' => '…']`. Nilai kosong ditampilkan "Belum diisi".
- `$reasons`: daftar alasan cepat untuk modal tolak (array string).

### Daftar centang pemeriksaan (v1.1)

Admin harus mencentang semua poin sebelum tombol **Setujui** aktif. Poin berbeda per jenis mitra; teksnya ada di `MitraVerifikasiService::CHECKLIST`.

| Jenis | Kunci poin |
|---|---|
| industri | `nib`, `kontak`, `identitas`, `duplikat` |
| institusi | `npsn`, `kontak`, `identitas`, `duplikat` |

- View `admin.verifikasi-mitra.show` menerima `$checklist` (kunci => teks) dan `$late` (bool).
- Form setujui mengirim `cek[]` berisi kunci poin yang dicentang. Server **wajib menolak** bila ada poin yang kurang (kembalikan flash `error`); validasi di browser saja tidak cukup.
- Teks poin yang dipenuhi disimpan di event riwayat sebagai `checks` (array teks), supaya keputusan bisa ditelusuri.
- Menolak tidak memakai daftar centang, hanya `alasan`.

### Terlambat dan kartu dashboard (v1.1)

- Pengajuan `menunggu` lebih dari 3 hari ditandai merah (`late` = true di tiap baris antrean, dan `$late` di halaman tinjau). Batasnya `MitraVerifikasiService::BATAS_HARI`.
- Dashboard admin (`admin.dashboard`) menerima `$mitraQueue`:
  `['count' => n, 'late_count' => n, 'items' => [['key','nama','jenis','submitted_at','late'], …]]` (maks. 4 item, terbaru dulu). Tanpa variabel ini, kartu tidak tampil.

### Aksi

| Route | Method | Input | Hasil |
|---|---|---|---|
| `admin.verifikasi-mitra.approve` | POST | `cek[]` (semua kunci poin) | status `disetujui`, notifikasi `mitra_approved` ke mitra, redirect ke detail dengan flash `success` |
| `admin.verifikasi-mitra.reject` | POST | `alasan` (wajib, 10–500) | status `ditolak`, notifikasi `mitra_rejected` (body berisi alasan), redirect ke detail |
| `mitra.verifikasi.submit` | POST | `pernyataan` (accepted) | status `menunggu`, notifikasi `mitra_submitted` ke semua admin, redirect ke status |

Keputusan hanya bisa diambil saat status `menunggu`; selain itu kembalikan flash `error`. Sidebar admin menampilkan jumlah antrean lewat `$mitraPendingCount` (view `layouts.partials.admin-nav`).

## 4. Notifikasi lonceng

Pakai notifikasi database Laravel yang sudah dipakai lonceng (`/notifications`). Jenis baru (ikon dan label sudah ada di `public/js/workspace/notifications.js`):

| `type` | Penerima | Judul | URL |
|---|---|---|---|
| `mitra_submitted` | Semua admin | Nama mitra (awali "Pengajuan ulang: " bila ajukan ulang) | detail di admin |
| `mitra_approved` | Akun mitra | Akun mitra Anda disetujui | `mitra.verifikasi.show` |
| `mitra_rejected` | Akun mitra | Pengajuan akun mitra ditolak | `mitra.verifikasi.show` |

Lonceng tampil untuk semua role yang login (`$wsBellOnly` di `layouts/app.blade.php`). `mitra_approved` dan `mitra_rejected` juga dikirim lewat email; `mitra_submitted` hanya di aplikasi.

## 5. Backend

| Bagian | Lokasi |
|---|---|
| Aturan status, antrean, bentuk data §2 dan §3 | `app/Services/MitraVerifikasiService.php` |
| Kolom status dan relasi riwayat | `app/Models/Concerns/PerluVerifikasi.php`, tabel `mitra_verifications` |
| Kunci akses `mitra.approved` | `app/Http/Middleware/EnsureMitraDisetujui.php` |
| Halaman mitra dan admin | `Mitra/VerifikasiController`, `Admin/AdminVerifikasiMitraController` |
| Pengiriman `$mitraApproval` dan `$mitraPendingCount` | view composer di `AppServiceProvider` |
| Tes | `tests/Feature/MitraApprovalTest.php` |

- Status `menunggu` disimpan sebagai `pending` di database.
- Mitra yang sudah ada saat migrasi dianggap `disetujui`, kecuali industri yang memang sudah `ditolak`.
- Instansi pemerintah tidak wajib mengisi NIB.
- Akun `draf` (belum mengajukan) tampil di tab **Belum diajukan** dan bisa dibuka, tetapi belum bisa disetujui atau ditolak. Tab **Semua** hanya menghitung yang sudah diajukan.
- `$mitraQueue` juga berisi `draf_count`, ditampilkan sebagai tautan kecil di kartu dashboard admin.
