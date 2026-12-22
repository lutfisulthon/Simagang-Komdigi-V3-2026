<?php

namespace Database\Seeders;

use App\Models\Industri;
use App\Models\Lowongan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data contoh lowongan untuk halaman Verifikasi Lowongan (admin) dan Lowongan Magang (institusi).
 *
 * - Memakai mitra PT Telkom Indonesia (industri@simagang.com) bila ada, plus 2 mitra contoh baru.
 * - 14 lowongan: 11 disetujui (9 dibuka, 2 ditutup), 2 pending, 1 ditolak.
 *   Admin melihat 14 (2 halaman), institusi hanya yang disetujui = 11 (juga 2 halaman).
 * - Aman dijalankan berulang (updateOrCreate per industri + judul).
 *
 *   php artisan db:seed --class=LowonganContohSeeder
 */
class LowonganContohSeeder extends Seeder
{
    public function run(): void
    {
        $mitra = $this->mitra();

        $data = [
            // [mitra, judul, posisi, divisi, kuota, durasi (bulan), status, status_verifikasi, hari lalu]
            [0, 'Magang Backend Developer', 'Backend Developer', 'Digital Business', 4, 3, 'dibuka', 'disetujui', 2],
            [0, 'Magang Network Engineer', 'Network Engineer', 'Infrastruktur Jaringan', 3, 4, 'dibuka', 'disetujui', 5],
            [0, 'Magang Data Analyst', 'Data Analyst', 'Business Intelligence', 2, 3, 'dibuka', 'disetujui', 8],
            [0, 'Magang UI/UX Designer', 'UI/UX Designer', 'Digital Product', 2, 3, 'dibuka', 'pending', 1],
            [0, 'Magang Customer Experience', 'Customer Service', 'Layanan Pelanggan', 5, 2, 'ditutup', 'disetujui', 40],
            [1, 'Magang Mobile Developer (Flutter)', 'Mobile Developer', 'Digital Banking', 3, 6, 'dibuka', 'disetujui', 3],
            [1, 'Magang Cyber Security Analyst', 'Security Analyst', 'Keamanan Informasi', 2, 6, 'dibuka', 'disetujui', 6],
            [1, 'Magang Quality Assurance', 'QA Tester', 'Digital Banking', 2, 3, 'dibuka', 'disetujui', 10],
            [1, 'Magang Akuntansi & Keuangan', 'Staf Keuangan', 'Keuangan', 2, 3, 'dibuka', 'pending', 0],
            [1, 'Magang Admin Operasional', 'Admin Operasional', 'Operasional', 4, 2, 'dibuka', 'ditolak', 12],
            [2, 'Magang Content Creator', 'Content Creator', 'Media Sosial', 3, 3, 'dibuka', 'disetujui', 4],
            [2, 'Magang Videografer & Editor', 'Video Editor', 'Produksi', 2, 3, 'dibuka', 'disetujui', 7],
            [2, 'Magang Digital Marketing', 'Digital Marketing', 'Pemasaran', 3, 3, 'dibuka', 'disetujui', 9],
            [2, 'Magang Graphic Designer', 'Graphic Designer', 'Produksi', 2, 2, 'ditutup', 'disetujui', 30],
        ];

        foreach ($data as [$m, $judul, $posisi, $divisi, $kuota, $durasi, $status, $verif, $hari]) {
            $industri = $mitra[$m];
            $waktu = now()->subDays($hari);

            $lowongan = Lowongan::updateOrCreate(
                ['industri_id' => $industri->id, 'judul_lowongan' => $judul],
                [
                    'posisi_magang' => $posisi,
                    'divisi' => $divisi,
                    'deskripsi_pekerjaan' => "Peserta magang akan bergabung dengan tim {$divisi} di {$industri->nama_industri} dan terlibat langsung dalam pekerjaan harian sebagai {$posisi}, didampingi mentor dari tim.",
                    'requirements' => "Mahasiswa aktif D3/S1 jurusan terkait\nMemahami dasar-dasar bidang {$posisi}\nMampu bekerja dalam tim dan berkomunikasi dengan baik\nBersedia magang minimal {$durasi} bulan",
                    'fasilitas' => "Sertifikat magang\nMentor pendamping\nRuang kerja dan akses internet",
                    'kuota_peserta' => $kuota,
                    'durasi_magang' => $durasi,
                    'status' => $status,
                    'status_verifikasi' => $verif,
                ]
            );

            // tanggal dibuat dibuat bervariasi agar urutan & tanggal di kartu terlihat wajar
            $lowongan->timestamps = false;
            $lowongan->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->save();
        }

        $this->command->info('Lowongan contoh: ' . count($data) . ' data dari ' . count($mitra) . ' mitra.');
    }

    /** @return Industri[] tiga mitra: PT Telkom (yang sudah ada) + dua mitra contoh. */
    private function mitra(): array
    {
        $telkom = Industri::where('nama_industri', 'PT Telkom Indonesia')->first()
            ?? $this->buatMitra('industri@simagang.com', 'PT Telkom Indonesia', 'Teknologi Informasi & Komunikasi', 'swasta', 'Jl. A.P. Pettarani, Makassar');

        return [
            $telkom,
            $this->buatMitra('mitra.bank@simagang.com', 'PT Bank Digital Nusantara', 'Perbankan & Keuangan', 'swasta', 'Jl. Jend. Sudirman No. 12, Makassar'),
            $this->buatMitra('mitra.media@simagang.com', 'CV Kreatif Media Sulawesi', 'Media & Industri Kreatif', 'swasta', 'Jl. Boulevard Panakkukang, Makassar'),
        ];
    }

    private function buatMitra(string $email, string $nama, string $bidang, string $jenis, string $alamat): Industri
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $nama, 'password' => Hash::make('password123'), 'role' => 'industri']
        );
        if (method_exists($user, 'assignRole') && ! $user->hasRole('industri')) {
            $user->assignRole('industri');
        }

        return Industri::updateOrCreate(
            ['user_id' => $user->id],
            [
                'nama_industri' => $nama,
                'bidang_industri' => $bidang,
                'jenis_lembaga' => $jenis,
                'alamat_industri' => $alamat,
                'kota_kabupaten' => 'Kota Makassar',
                'email_industri' => $email,
                'nomor_telepon_industri' => '0411-' . (400000 + crc32($email) % 400000),
                'status' => 'disetujui',
                'is_active' => true,
            ]
        );
    }
}
