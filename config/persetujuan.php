<?php

/*
 * Teks persetujuan penggunaan data dan NDA.
 *
 * Teks di bawah masih DRAF, ganti dengan teks resmi kantor. Setiap kali isinya berubah, ganti juga 'versi':
 * semua akun terkait akan diminta menyetujui ulang, dan persetujuan versi lama tetap tersimpan.
 */
return [
    // Dimatikan hanya untuk test (lihat phpunit.xml) atau keadaan darurat.
    'wajib' => env('PERSETUJUAN_WAJIB', true),

    'versi' => 'draf-2',

    // Centang di form pengajuan magang (kampus/sekolah).
    'pengajuan' => 'Saya menyatakan seluruh calon peserta di atas sudah mengizinkan datanya (nama, email, nomor telepon, jurusan, jenis kelamin, dan keahlian) dikirim ke kantor tujuan untuk seleksi dan pembuatan akun SIMAGANG.',

    // Disetujui sekali per akun: peserta saat pertama masuk, mitra setelah akunnya disetujui admin.
    'dokumen' => [
        'intern' => [
            'data' => [
                'judul' => 'Penggunaan data pribadi',
                'isi' => 'Saya mengizinkan data profil, foto, absensi, logbook, dan nilai saya dipakai kantor magang, mentor, admin SIMAGANG, dan kampus/sekolah asal untuk pengelolaan akun, penilaian, surat, dan sertifikat.',
            ],
            'nda' => [
                'judul' => 'Kerahasiaan (NDA)',
                'isi' => 'Saya menjaga kerahasiaan data, dokumen, dan kode sumber kantor, termasuk setelah magang selesai. Pelanggaran dapat membatalkan status magang dan sertifikat.',
            ],
        ],

        'institusi' => [
            'data' => [
                'judul' => 'Penggunaan data institusi',
                'isi' => 'Saya mengizinkan data institusi dan penanggung jawab dipakai admin SIMAGANG dan kantor tujuan untuk pengelolaan akun, pengajuan, dan surat magang.',
            ],
            'nda' => [
                'judul' => 'Kerahasiaan (NDA)',
                'isi' => 'Saya mewakili institusi menjaga kerahasiaan data peserta, memakainya hanya untuk program magang, dan tidak membagikannya tanpa izin.',
            ],
        ],

        'industri' => [
            'data' => [
                'judul' => 'Penggunaan data kantor',
                'isi' => 'Saya mengizinkan data kantor dan penanggung jawab dipakai untuk pengelolaan akun, surat, dan sertifikat, serta profil dan lowongan kantor ditampilkan ke umum.',
            ],
            'nda' => [
                'judul' => 'Kerahasiaan (NDA)',
                'isi' => 'Saya mewakili kantor menjaga kerahasiaan data peserta, memakainya hanya untuk program magang, dan tidak membagikannya tanpa izin.',
            ],
        ],
    ],
];
