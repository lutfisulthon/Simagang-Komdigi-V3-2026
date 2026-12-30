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

    'versi' => 'draf-2026-12-30',

    // Centang di form pengajuan magang (kampus/sekolah).
    'pengajuan' => 'Saya menyatakan seluruh calon peserta di atas sudah mengizinkan datanya (nama, email, nomor telepon, jurusan, jenis kelamin, dan keahlian) dikirim ke kantor tujuan untuk seleksi dan pembuatan akun SIMAGANG.',

    // Disetujui sekali per akun: peserta saat pertama masuk, mitra setelah akunnya disetujui admin.
    'dokumen' => [
        'intern' => [
            'data' => [
                'judul' => 'Penggunaan data pribadi',
                'poin' => [
                    'Data yang dipakai: nama, email, nomor telepon, jenis kelamin, asal sekolah atau kampus, foto, serta catatan absensi, logbook, penilaian, dan laporan selama magang.',
                    'Data dipakai untuk membuat dan mengelola akun, membimbing dan menilai magang, serta menerbitkan surat dan sertifikat.',
                    'Data dapat dilihat oleh kantor tempat magang, mentor, admin SIMAGANG, dan sekolah atau kampus asal.',
                ],
                'pernyataan' => 'Saya mengizinkan data saya digunakan untuk keperluan di atas.',
            ],
            'nda' => [
                'judul' => 'Perjanjian kerahasiaan (NDA)',
                'poin' => [
                    'Menjaga kerahasiaan data, dokumen, akun, dan informasi internal kantor yang diketahui selama magang.',
                    'Tidak menyebarkan kode sumber atau berkas internal tanpa izin tertulis dari kantor.',
                    'Kewajiban ini tetap berlaku setelah masa magang selesai.',
                    'Pelanggaran dapat berakibat status magang dicabut, sertifikat tidak diterbitkan, dan catatan evaluasi dikirim ke sekolah atau kampus asal.',
                ],
                'pernyataan' => 'Saya menyetujui dan akan mematuhi perjanjian kerahasiaan ini.',
            ],
        ],

        'institusi' => [
            'data' => [
                'judul' => 'Penggunaan data institusi',
                'poin' => [
                    'Data yang dipakai: identitas sekolah atau kampus serta nama, email, dan nomor telepon penanggung jawab.',
                    'Data dipakai untuk mengelola akun, memproses pengajuan magang, dan surat-menyurat.',
                    'Data dapat dilihat oleh admin SIMAGANG dan kantor yang menerima pengajuan Anda.',
                ],
                'pernyataan' => 'Saya mengizinkan data institusi digunakan untuk keperluan di atas.',
            ],
            'nda' => [
                'judul' => 'Perjanjian kerahasiaan (NDA)',
                'poin' => [
                    'Menjaga kerahasiaan data peserta, absensi, logbook, dan nilai yang dapat dilihat di SIMAGANG.',
                    'Memakai data tersebut hanya untuk keperluan program magang dan tidak membagikannya ke pihak lain tanpa izin.',
                    'Mengirim data calon peserta hanya setelah mendapat izin dari yang bersangkutan.',
                    'Menjaga akun dan password agar tidak dipakai pihak yang tidak berwenang.',
                ],
                'pernyataan' => 'Saya mewakili institusi menyetujui dan akan mematuhi perjanjian kerahasiaan ini.',
            ],
        ],

        'industri' => [
            'data' => [
                'judul' => 'Penggunaan data kantor',
                'poin' => [
                    'Data yang dipakai: identitas kantor serta nama, email, dan nomor telepon penanggung jawab.',
                    'Data dipakai untuk mengelola akun, menampilkan lowongan dan profil kantor, serta menerbitkan surat dan sertifikat.',
                    'Profil kantor dan lowongan yang disetujui dapat dilihat umum di halaman depan SIMAGANG.',
                ],
                'pernyataan' => 'Saya mengizinkan data kantor digunakan untuk keperluan di atas.',
            ],
            'nda' => [
                'judul' => 'Perjanjian kerahasiaan (NDA)',
                'poin' => [
                    'Menjaga kerahasiaan data calon peserta dan peserta magang yang diterima lewat SIMAGANG.',
                    'Memakai data tersebut hanya untuk seleksi, pembuatan akun, pembimbingan, dan penilaian magang.',
                    'Tidak membagikan data peserta ke pihak lain tanpa izin yang bersangkutan.',
                    'Menjaga akun dan password agar tidak dipakai pihak yang tidak berwenang.',
                ],
                'pernyataan' => 'Saya mewakili kantor menyetujui dan akan mematuhi perjanjian kerahasiaan ini.',
            ],
        ],
    ],
];
