<?php

namespace Database\Seeders;

use App\Models\Intern;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Data contoh untuk panel industri (akun industri@simagang.com / PT Telkom Indonesia), supaya dashboard,
 * Pengajuan, Peserta Magang, Absensi, Logbook, Mikro Skill, dan Laporan tidak kosong saat diuji.
 *
 * Membuat:
 *   - 4 pengajuan dari Universitas Hasanuddin (institusi@simagang.com) ke lowongan PT Telkom:
 *     diterima, menunggu, revisi, ditolak;
 *   - 3 peserta aktif dari pengajuan yang diterima (akun anak magang baru, password: password123);
 *   - absensi 5 hari terakhir + hari ini, logbook, mikro skill, dan 1 laporan akhir menunggu penilaian.
 *
 * Aman dijalankan berulang (tidak membuat data ganda).
 * Jalankan: php artisan db:seed --class=IndustriContohSeeder
 */
class IndustriContohSeeder extends Seeder
{
    public function run(): void
    {
        $industri = User::where('email', 'industri@simagang.com')->first()?->industri;
        $institusi = User::where('email', 'institusi@simagang.com')->first()?->institusi;
        if (! $industri || ! $institusi) {
            $this->command?->warn('Akun industri@simagang.com atau institusi@simagang.com belum ada; jalankan DatabaseSeeder dulu.');

            return;
        }

        $lowongan = fn (string $judul) => $industri->lowongans()->where('judul_lowongan', $judul)->value('id')
            ?? $industri->lowongans()->value('id');

        $peserta = [
            ['nama' => 'Rina Amalia', 'email' => 'rina.amalia@example.com', 'jk' => 'P', 'jurusan' => 'Teknik Informatika'],
            ['nama' => 'Dimas Pratama', 'email' => 'dimas.pratama@example.com', 'jk' => 'L', 'jurusan' => 'Sistem Informasi'],
            ['nama' => 'Nadia Putri', 'email' => 'nadia.putri@example.com', 'jk' => 'P', 'jurusan' => 'Teknik Informatika'],
        ];

        // ── 1) Pengajuan dengan beragam status ──
        $pengajuan = [
            ['SEED/TELKOM/01', 'Magang Backend Developer', 'approved', 40, $peserta],
            ['SEED/TELKOM/02', 'Magang Data Analyst', 'pending', 3, [
                ['nama' => 'Fajar Ramadhan', 'email' => 'fajar.ramadhan@example.com', 'jk' => 'L', 'jurusan' => 'Statistika'],
                ['nama' => 'Aulia Rahman', 'email' => 'aulia.rahman@example.com', 'jk' => 'P', 'jurusan' => 'Matematika'],
            ]],
            ['SEED/TELKOM/03', 'Magang Network Engineer', 'revised', 7, [
                ['nama' => 'Yusuf Hidayat', 'email' => 'yusuf.hidayat@example.com', 'jk' => 'L', 'jurusan' => 'Teknik Elektro'],
            ]],
            ['SEED/TELKOM/04', 'Magang UI/UX Designer', 'rejected', 12, [
                ['nama' => 'Salsa Nabila', 'email' => 'salsa.nabila@example.com', 'jk' => 'P', 'jurusan' => 'Desain Komunikasi Visual'],
            ]],
        ];

        $detailIds = [];
        foreach ($pengajuan as [$noSurat, $judul, $status, $hariLalu, $orang]) {
            $id = DB::table('pengajuans')->where('no_surat', $noSurat)->value('id');
            $row = [
                'institusi_id' => $institusi->id,
                'lowongan_id' => $lowongan($judul),
                'surat_path' => 'pengajuan/contoh-surat.pdf',
                'status' => $status,
                'tujuan_surat' => 'PT Telkom Indonesia',
                'start_date' => now()->subDays(30)->toDateString(),
                'end_date' => now()->addMonths(2)->toDateString(),
                'keperluan' => 'Magang',
                'admin_note' => $status === 'revised' ? 'Mohon lampirkan transkrip nilai terbaru.' : null,
                'updated_at' => now()->subDays($hariLalu),
            ];
            if (! $id) {
                $id = DB::table('pengajuans')->insertGetId($row + ['no_surat' => $noSurat, 'created_at' => now()->subDays($hariLalu)]);
            } else {
                DB::table('pengajuans')->where('id', $id)->update($row);
            }

            foreach ($orang as $o) {
                DB::table('pengajuan_details')->updateOrInsert(
                    ['pengajuan_id' => $id, 'email' => $o['email']],
                    ['nama' => $o['nama'], 'jenis_kelamin' => $o['jk'], 'jurusan' => $o['jurusan'], 'no_telp' => '0812' . random_int(10000000, 99999999), 'created_at' => now(), 'updated_at' => now()]
                );
                $detailIds[$o['email']] = DB::table('pengajuan_details')->where('pengajuan_id', $id)->where('email', $o['email'])->value('id');
            }
        }

        // ── 2) Peserta aktif dari pengajuan yang diterima ──
        $interns = [];
        foreach ($peserta as $o) {
            $userData = ['name' => $o['nama'], 'password' => Hash::make('password123'), 'email_verified_at' => now()];
            if (Schema::hasColumn('users', 'role')) {
                $userData['role'] = 'intern';
            }
            $user = User::where('email', $o['email'])->first() ?? User::create($userData + ['email' => $o['email']]);
            $user->syncRoles(['intern']);

            $internData = [
                'pengajuan_detail_id' => $detailIds[$o['email']],
                'gender' => $o['jk'] === 'L' ? 'Laki-laki' : 'Perempuan',
                'education_level' => 'S1/D4',
                'major' => $o['jurusan'],
                'phone' => '0812' . random_int(10000000, 99999999),
                'institution' => $institusi->nama_institusi,
                'purpose' => 'Magang',
                'start_date' => now()->subDays(30)->toDateString(),
                'end_date' => now()->addMonths(2)->toDateString(),
                'is_active' => true,
            ];
            if (Schema::hasColumn('interns', 'name')) {
                $internData['name'] = $o['nama'];
            }
            $interns[] = Intern::updateOrCreate(['user_id' => $user->id], $internData);
        }

        // ── 3) Absensi 5 hari kerja terakhir + hari ini ──
        $today = now('Asia/Makassar')->startOfDay();
        foreach ($interns as $idx => $intern) {
            for ($d = 7; $d >= 0; $d--) {
                $date = $today->copy()->subDays($d);
                if ($date->isWeekend()) {
                    continue;
                }
                // Hari ini: peserta pertama & kedua hadir, peserta ketiga belum absen
                if ($d === 0 && $idx === 2) {
                    continue;
                }
                $status = ($d === 3 && $idx === 1) ? 'izin' : 'hadir';
                DB::table('attendances')->updateOrInsert(
                    ['intern_id' => $intern->id, 'date' => $date->toDateString()],
                    [
                        'status' => $status,
                        'check_in' => $status === 'hadir' ? sprintf('07:%02d:00', 40 + $idx * 6) : null,
                        'check_out' => $status === 'hadir' && $d > 0 ? '16:05:00' : null,
                        'note' => $status === 'izin' ? 'Keperluan keluarga' : null,
                        'document_status' => $status === 'izin' ? 'pending' : null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }

        // ── 4) Logbook ──
        $kegiatan = [
            'Membuat endpoint REST untuk modul presensi dan menulis pengujiannya.',
            'Rapat harian tim, lalu memperbaiki bug validasi pada form pendaftaran.',
            'Menyusun dokumentasi API dan merapikan struktur folder proyek.',
        ];
        foreach ($interns as $idx => $intern) {
            foreach ([1, 2] as $n) {
                $date = $today->copy()->subDays($n)->toDateString();
                DB::table('logbooks')->updateOrInsert(
                    ['intern_id' => $intern->id, 'date' => $date],
                    [
                        'activity' => $kegiatan[($idx + $n) % 3],
                        'approval_status' => $n === 1 ? 'pending' : 'approved',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }

        // ── 5) Mikro skill ──
        // Gambar placeholder agar foto bukti tidak 404 (dibaca dari storage/app/private/micro-skills)
        $fotoBukti = 'private/micro-skills/contoh-seed.png';
        if (! is_file(storage_path('app/' . $fotoBukti))) {
            @mkdir(dirname(storage_path('app/' . $fotoBukti)), 0755, true);
            file_put_contents(storage_path('app/' . $fotoBukti), base64_decode('iVBORw0KGgoAAAANSUhEUgAAAUAAAADICAIAAAAWZq/8AAACk0lEQVR42u3cvZGCUBSA0YdDgD1ZDCFNGNkEIcXYBR3QgESMseNPoOLjPs9J192ZvfLNfTgO1TgtCYhpZwQgYEDAgIBBwICAAQEDAgYBAwIGBAwCBgQMCBgQMAgYEDAgYEDAIGBAwICAQcCAgAEBAwIGAQMCBgQMCBgEDAgYEDAIGBAwIGBAwCBgQMCAgEHAgIABAQMCBgEDAgYEDAgYBAwIGBAwCBgQMCBgQMAgYEDAgIABAUMJaiP4gbaf//MfH7rGu7+qapwWU5CujAWMdGXsHli9ZoKAXakmI2Bco+YjYEDA1ospIWAQMBaLWQkYEDAIGBAwIGBAwCBgQMCAgAEBQ/JMLDbofNw/+9HhdDEfAROs2/vXKFnAREr34a/IWMAES1fGyYdYFFDv1/8OAiZPdRoWMFHr1bCAiV2vhgVM7Ho1LGBSAXVpWMCAgMm0GC1hAQMCJtNKtIQFDAgYELDzs1O0gAEBAwIGAQMCBgQMCBgEDAiYD+V6aqSnVQoYEDAgYKdo52cBAwJmwyvR+hUwIGB+vhitXwETtS71CpioDatXwERtWL0CJmrD6hUwURtWb1y1ERTQ8NuPj5SugAmZsXQFzEZP1C9K1q2A8X0Pkg+xAAGDgAEBAwIGBAwCBgQMCBgQMAiYW0PXGIJZCRgQsMViSgIGBGy9YD4Cdo2aDAJ2pZpJMapxWkxhPW0/G4J0BSxj6SJgcA8MCBgQMAgYEDAgYEDAIGBAwICAAQGDgAEBAwIGAQMCBgQMCBgEDAgYEDAgYBAwIGBAwCBgQMCAgAEBg4ABAQMCBgEDAgYEDAgYBAwIGBAwIGAQMCBgQMAgYEDAgIABAYOAAQEDAgYEDAIGBAwIGAQMCBgQMCBgKNUVTJeU5X8E2/gAAAAASUVORK5CYII='));
        }
        foreach ($interns as $idx => $intern) {
            DB::table('micro_skill_submissions')->updateOrInsert(
                ['intern_id' => $intern->id, 'title' => 'Dasar Keamanan Siber'],
                [
                    'description' => 'Menyelesaikan modul pengenalan keamanan siber.',
                    'photo_path' => $fotoBukti,
                    'status' => 'approved',
                    'submitted_at' => now()->subDays(4 + $idx),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // ── 6) Laporan akhir menunggu penilaian ──
        DB::table('final_reports')->updateOrInsert(
            ['intern_id' => $interns[0]->id],
            [
                'file_path' => 'final-reports/contoh-laporan.pdf',
                'file_name' => 'Laporan Akhir - ' . $peserta[0]['nama'] . '.pdf',
                'status' => 'pending',
                'needs_revision' => false,
                'include_task_recap' => false,
                'submitted_at' => now()->subDay(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $this->command?->info('Data contoh industri siap: 4 pengajuan, 3 peserta aktif, absensi, logbook, mikro skill, laporan.');
    }
}
