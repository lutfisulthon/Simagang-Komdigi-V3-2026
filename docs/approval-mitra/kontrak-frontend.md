# Kontrak frontend: approval akun mitra

Versi 1.1, 22 Desember 2026. Frontend sudah selesai dan bisa dicoba dengan data contoh di lokal. Dokumen ini menjelaskan data yang perlu dikirim backend supaya tampilan yang sama berjalan dengan data asli.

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
| `status` | `menunggu` (bawaan), `disetujui`, `ditolak`, `semua` |
| `jenis` | `industri`, `institusi`, atau kosong |
| `q` | Cari nama mitra, nama penanggung jawab, atau email |

View `admin.verifikasi-mitra.index` menerima:
- `$rows`: paginator 10 per halaman (dipakai `<x-pager>`). Isi tiap baris sama seperti §2, ditambah `key` (id unik untuk URL) dan `is_live` (selalu `false` di backend asli, hanya untuk label "AKUN UJI" di preview).
- `$counts`: `['menunggu' => n, 'disetujui' => n, 'ditolak' => n, 'semua' => n]`.
- `$status`, `$jenis`, `$q`: filter yang sedang aktif.

Urutan: tab "Menunggu" diurutkan dari yang paling lama menunggu (`submitted_at` naik). Tab lain dari yang terbaru.

### Detail: `admin.verifikasi-mitra.show/{key}`

- `$row`: sama seperti satu baris antrean. `profil` berisi pasangan label → nilai (urutan dipertahankan), misalnya `['Jenis lembaga' => 'Swasta', 'NIB' => '…']`. Nilai kosong ditampilkan "Belum diisi".
- `$reasons`: daftar alasan cepat untuk modal tolak (array string).

### Daftar centang pemeriksaan (v1.1)

Admin harus mencentang semua poin sebelum tombol **Setujui** aktif. Poin berbeda per jenis mitra; teksnya ada di `ApprovalPreview::CHECKLIST` (`routes/approval-preview.php`), pindahkan ke config atau enum di backend.

| Jenis | Kunci poin |
|---|---|
| industri | `nib`, `kontak`, `identitas`, `duplikat` |
| institusi | `npsn`, `kontak`, `identitas`, `duplikat` |

- View `admin.verifikasi-mitra.show` menerima `$checklist` (kunci => teks) dan `$late` (bool).
- Form setujui mengirim `cek[]` berisi kunci poin yang dicentang. Server **wajib menolak** bila ada poin yang kurang (kembalikan flash `error`); validasi di browser saja tidak cukup.
- Teks poin yang dipenuhi disimpan di event riwayat sebagai `checks` (array teks), supaya keputusan bisa ditelusuri.
- Menolak tidak memakai daftar centang, hanya `alasan`.

### Terlambat dan kartu dashboard (v1.1)

- Pengajuan `menunggu` lebih dari 3 hari ditandai merah (`late` = true di tiap baris antrean, dan `$late` di halaman tinjau). Batasnya `ApprovalPreview::LATE_DAYS`.
- Dashboard admin (`admin.dashboard`) menerima `$mitraQueue`:
  `['count' => n, 'late_count' => n, 'items' => [['key','nama','jenis','submitted_at','late'], …]]` (maks. 4 item, terbaru dulu). Tanpa variabel ini, kartu tidak tampil.

### Aksi

| Route | Method | Input | Hasil |
|---|---|---|---|
| `admin.verifikasi-mitra.approve` | POST | – | status `disetujui`, notifikasi `mitra_approved` ke mitra, redirect ke detail dengan flash `success` |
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

Saat ini lonceng hanya tampil untuk super admin, admin full, mentor, dan intern. Di preview, lonceng juga tampil untuk mitra dan admin lain lewat `$wsBellOnly` di `layouts/app.blade.php`. Untuk produksi, ubah syarat itu supaya lonceng tampil bagi semua role yang login. Email ke mitra opsional.

## 5. Yang perlu dikerjakan backend

1. **Status institusi:** tambah kolom `status` di tabel `institusis` (industri sudah punya: `pending`, `disetujui`, `ditolak`). Tambah juga `submitted_at`, `reviewed_at`, `reviewed_by`, dan `rejection_reason` di kedua tabel, atau satu tabel riwayat `mitra_verifications` untuk `history`.
2. **Data lama:** semua mitra yang sudah ada dianggap `disetujui` lewat migrasi data. Saat ini banyak industri berstatus `pending` hanya karena itu nilai bawaan kolomnya.
3. **Kunci akses:** buat middleware, misalnya `mitra.approved`, di grup route industri dan institusi, kecuali dashboard, profil, dan halaman status. Kalau belum disetujui, redirect ke `mitra.verifikasi.show` dengan flash `info`. Frontend sudah mengunci menu sidebar, tombol "Buat Lowongan", dan kartu statistik; tautan lain di dashboard tetap butuh middleware ini.
4. **Mitra yang ditambah admin** (menu Mitra) langsung `disetujui`. Ini sudah berjalan untuk industri.
5. **Pendaftaran mandiri** (`/register-industri`, `/institusi/create`) membuat akun berstatus `draf`.
6. **Kunci profil saat `menunggu`:** profil dibuat hanya-baca selama ditinjau, dan dibuka lagi bila ditolak. Frontend baru menampilkan anjuran teks.
7. **Verifikasi email** saat membuat akun, dan jadikan syarat sebelum bisa mengajukan (frontend belum memiliki langkahnya).
8. **Pembersihan berkala** akun `draf` yang tidak aktif lama (usulan 30 hari) lewat perintah terjadwal.
9. **Teks lama peninjauan** "1–3 hari kerja" di halaman status mitra adalah angka contoh. Ganti dengan target yang disepakati tim.
10. **Pesan sukses** setelah membuat akun sudah diubah di `DaftarAkunController` dan `DaftarInstitusiController` (hanya teks) agar menyebut langkah lengkapi profil dan ajukan verifikasi.

## 6. Preview lokal (hapus setelah backend siap)

| File | Fungsi |
|---|---|
| `routes/approval-preview.php` | Route, data contoh (cache file), view composer; hanya dimuat bila `APP_ENV=local` |
| `public/js/approval/preview-notif.js` | Menggabungkan notifikasi contoh ke lonceng |
| akhir `routes/web.php` | `require` file preview |

Cara mencoba:
1. Login `mitra.bank@simagang.com`, buka **Status Verifikasi**. Panel "Simulasi (lokal)" mengubah status tanpa menunggu admin. "Data asli" kembali ke status di database.
2. Ajukan verifikasi, lalu login admin (`superadmin@simagang.com` atau `admin@simagang.com`) dan buka **Verifikasi Mitra**.
3. Setujui atau tolak, lalu kembali ke akun mitra. Notifikasi muncul di lonceng dan status berubah.
4. Tombol "Reset data contoh" di halaman admin mengembalikan semua data contoh ke awal.

Data preview tidak mengubah tabel apa pun. Keputusan admin hanya tersimpan di cache file `approval-preview:v1`.

## Catatan v1.2: akun draf terlihat oleh admin

- Antrean admin memuat semua akun mitra, termasuk yang baru mendaftar dan belum mengajukan (status `draf`). Tab **Belum diajukan** menampilkannya, tab **Semua** hanya menghitung yang sudah diajukan. Halaman detail untuk `draf` tidak punya tombol setujui/tolak.
- `$mitraQueue` bertambah `draf_count` (jumlah akun belum mengajukan), ditampilkan sebagai tautan kecil di kartu dashboard admin.
- Status `menunggu` hanya lahir dari tombol Ajukan. Nilai bawaan `industris.status = 'pending'` TIDAK berarti sudah diajukan: menyimpan profil tidak boleh mengubah status menjadi menunggu. Backend sebaiknya memakai nilai `draf` terpisah atau kolom `submitted_at`.
- Preview lokal: institusi tidak punya kolom status, jadi akun dibuat sebelum `LEGACY_CUTOFF` (22 Des 2026 22:00) dianggap `disetujui`, sisanya `draf`. Backend asli tidak butuh ini karena ada kolom status dan migrasi data lama (poin 1 dan 2 di atas).
- Urutan antrean admin (tab Menunggu dan kartu dashboard): pengajuan **terbaru di atas**. Yang menunggu lebih dari 3 hari tetap ditandai (`late`) dan dihitung di `late_count`, tetapi tidak lagi dipaksa naik ke atas.
