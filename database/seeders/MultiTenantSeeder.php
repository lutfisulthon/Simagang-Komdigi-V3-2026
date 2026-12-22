<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Industri;
use App\Models\Institusi;
use App\Models\Intern;
use App\Models\Logbook;
use App\Models\Lowongan;
use App\Models\Mentor;
use App\Models\Pengajuan;
use App\Models\PengajuanDetail;
use App\Models\Team;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data uji multi-tenant (khusus lokal / pengembangan, JANGAN dijalankan di produksi).
 *
 *   php artisan db:seed --class=MultiTenantSeeder
 *
 * Isi:
 *   - 3 tenant: BBLSDM Makassar (WITA, data yang sudah ada), Balai Uji Jakarta (WIB),
 *     Balai Uji Jayapura (WIT).
 *   - Tiap balai uji: 1 admin, 2 tim, 2 mentor, 4 peserta (workspace dibuat otomatis
 *     oleh WorkspaceProvisioner), absensi & logbook 5 hari kerja terakhir, 1 lowongan per tim.
 *   - 2 akun institusi global (kampus & sekolah) yang mengajukan magang ke kedua balai uji.
 *   - Data lama tanpa tenant_id (mis. dari DatabaseSeeder di database baru) dirapikan ke BBLSDM.
 *
 * Aman dijalankan ulang: semua data dicari dulu lewat email / nama sebelum dibuat.
 * Semua akun berpassword "password123".
 */
class MultiTenantSeeder extends Seeder
{
    private const PASSWORD = 'password123';

    private const GLOBAL_ROLES = ['super_admin', 'institusi'];

    private const BALAI_UJI = [
        [
            'kode' => 'uji-jakarta',
            'nama_tenant' => 'Balai Uji Jakarta',
            'kota' => 'Jakarta',
            'kota_kabupaten' => 'Kota Jakarta Pusat',
            'alamat' => 'Jl. Uji Coba No. 1, Jakarta Pusat (data uji)',
            'zona_waktu' => 'Asia/Jakarta',
            'peserta' => ['Andi Pratama', 'Bella Kusuma', 'Citra Lestari', 'Dimas Saputra'],
            'mentor' => ['Eko Wibowo', 'Fitri Handayani'],
        ],
        [
            'kode' => 'uji-jayapura',
            'nama_tenant' => 'Balai Uji Jayapura',
            'kota' => 'Jayapura',
            'kota_kabupaten' => 'Kota Jayapura',
            'alamat' => 'Jl. Uji Coba No. 2, Jayapura (data uji)',
            'zona_waktu' => 'Asia/Jayapura',
            'peserta' => ['Gita Wonda', 'Hendra Kogoya', 'Intan Rumbiak', 'Joko Mandowen'],
            'mentor' => ['Kristian Yoku', 'Lusi Ayomi'],
        ],
    ];

    /** @var array<int, array{0:string,1:string,2:string}> baris tabel ringkasan akun */
    private array $akun = [];

    public function run(): void
    {
        // Seeder tidak perlu broadcast realtime (pesan sambutan workspace); hindari galat bila Reverb mati.
        config(['broadcasting.default' => 'null']);

        $bblsdm = $this->tenantBblsdm();
        $this->rapikanDataTanpaTenant($bblsdm);

        $institusi = $this->institusiGlobal();

        foreach (self::BALAI_UJI as $data) {
            $tenant = Tenant::updateOrCreate(['kode' => $data['kode']], [
                'nama_tenant' => $data['nama_tenant'],
                'alamat' => $data['alamat'],
                'kota_kabupaten' => $data['kota_kabupaten'],
                'email' => $data['kode'] . '@simagang.test',
                'zona_waktu' => $data['zona_waktu'],
                'is_active' => true,
            ]);

            $lowongans = Tenant::runAs($tenant, fn () => $this->isiBalai($tenant, $data));

            // Pengajuan dibuat oleh akun kampus (global); tenant-nya ikut lowongan yang dituju.
            $this->pengajuan($institusi['kampus'], $lowongans[0], $data['kota']);
        }

        $this->command?->info('Tenant: ' . Tenant::orderBy('id')->get()
            ->map(fn ($t) => "{$t->nama_tenant} ({$t->label_zona_waktu})")->implode(', '));
        $this->command?->table(['Akun', 'Email', 'Tenant'], $this->akun);
        $this->command?->info('Password semua akun: ' . self::PASSWORD
            . '. Akun BBLSDM yang sudah ada (mis. admin@simagang.com) dipakai untuk tenant BBLSDM.');
    }

    private function tenantBblsdm(): Tenant
    {
        return Tenant::firstOrCreate(['kode' => 'bblsdm-makassar'], [
            'nama_tenant' => 'BBLSDM Komdigi Makassar',
            'logo' => 'vendor/logo_komdigi.png',
            'alamat' => 'Jl. Prof. Dr. Abdurrahman Basalamah II No.25',
            'kota_kabupaten' => 'Kota Makassar',
            'nomor_telepon' => '0411-4660084',
            'zona_waktu' => 'Asia/Makassar',
        ]);
    }

    /**
     * Di database baru, DatabaseSeeder membuat data tanpa login sehingga tenant_id kosong.
     * Samakan dengan hasil migration: semua data lama milik BBLSDM, kecuali akun global.
     */
    private function rapikanDataTanpaTenant(Tenant $bblsdm): void
    {
        $akunGlobal = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', User::class)
            ->whereIn('roles.name', self::GLOBAL_ROLES)
            ->pluck('model_has_roles.model_id')
            ->merge(DB::table('users')->whereIn('role', self::GLOBAL_ROLES)->pluck('id'))
            ->unique();

        DB::table('users')->whereNull('tenant_id')->whereNotIn('id', $akunGlobal)
            ->update(['tenant_id' => $bblsdm->id]);

        foreach (['teams', 'mentors', 'interns', 'industris', 'lowongans', 'pengajuans', 'workspaces',
            'sharing_sessions', 'activity_posts', 'public_chat_messages'] as $table) {
            DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => $bblsdm->id]);
        }

        $salinan = [
            'attendances' => ['intern_id', 'interns'], 'logbooks' => ['intern_id', 'interns'],
            'certificates' => ['intern_id', 'interns'], 'final_reports' => ['intern_id', 'interns'],
            'micro_skill_submissions' => ['intern_id', 'interns'],
            'channels' => ['workspace_id', 'workspaces'], 'tasks' => ['workspace_id', 'workspaces'],
        ];

        foreach ($salinan as $table => [$fk, $parent]) {
            DB::table($table)->join($parent, "{$parent}.id", '=', "{$table}.{$fk}")
                ->whereNull("{$table}.tenant_id")
                ->update(["{$table}.tenant_id" => DB::raw("{$parent}.tenant_id")]);
            DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => $bblsdm->id]);
        }
    }

    /** @return array{kampus: Institusi, sekolah: Institusi} */
    private function institusiGlobal(): array
    {
        $buat = function (string $email, string $nama, string $jenis, string $noHp) {
            $user = $this->user($email, "Admin {$nama}", 'institusi');

            $this->akun[] = ['Institusi (global)', $email, '-'];

            return Institusi::updateOrCreate(['user_id' => $user->id], [
                'nama_institusi' => $nama,
                'jenis_institusi' => $jenis,
                'no_hp' => $noHp,
                'is_active' => true,
            ]);
        };

        return [
            'kampus' => $buat('kampus.uji@simagang.test', 'Universitas Uji Nusantara', 'kampus', '081200000001'),
            'sekolah' => $buat('sekolah.uji@simagang.test', 'SMK Uji Digital', 'sekolah', '081200000002'),
        ];
    }

    /** Dijalankan di dalam Tenant::runAs($tenant). @return array<int, Lowongan> */
    private function isiBalai(Tenant $tenant, array $data): array
    {
        $kota = $data['kota'];
        $slug = strtolower($kota);

        $admin = $this->user("admin.{$slug}@simagang.test", "Admin {$data['nama_tenant']}", 'admin_full');
        $this->akun[] = ['Admin balai', $admin->email, $tenant->nama_tenant];

        // Balai sebagai "industri" penyelenggara lowongan, sama seperti BBLSDM.
        $industri = Industri::updateOrCreate(['user_id' => $admin->id, 'nama_industri' => $data['nama_tenant']], [
            'bidang_industri' => 'Pemerintahan',
            'jenis_lembaga' => 'Instansi Pemerintah',
            'alamat_industri' => $data['alamat'],
            'kota_kabupaten' => $data['kota_kabupaten'],
            'email_industri' => $tenant->email,
            'nomor_telepon_industri' => '0000-000000',
            'status' => 'disetujui',
            'is_active' => true,
        ]);

        $lowongans = [];

        foreach (["Tim Aplikasi {$kota}", "Tim Media {$kota}"] as $t => $namaTim) {
            $team = Team::firstOrCreate(['name' => $namaTim]);

            $mentorNama = $data['mentor'][$t];
            $mentorEmail = 'mentor' . ($t + 1) . ".{$slug}@simagang.test";
            $mentorUser = $this->user($mentorEmail, $mentorNama, 'mentor');
            $mentor = Mentor::updateOrCreate(['email' => $mentorEmail], [
                'name' => $mentorNama,
                'position' => 'Pembimbing ' . $namaTim,
                'is_active' => true,
                'user_id' => $mentorUser->id,
                'team_id' => $team->id,
            ]);
            $this->akun[] = ['Mentor', $mentorEmail, $tenant->nama_tenant];

            foreach (array_slice($data['peserta'], $t * 2, 2) as $i => $nama) {
                $no = $t * 2 + $i + 1;
                $email = "intern{$no}.{$slug}@simagang.test";
                $user = $this->user($email, $nama, 'intern');

                $intern = Intern::updateOrCreate(['user_id' => $user->id], [
                    'name' => $nama,
                    'gender' => $no % 2 ? 'Laki-laki' : 'Perempuan',
                    'education_level' => $no === 4 ? 'SMA/SMK' : 'S1/D4',
                    'major' => $t === 0 ? 'Teknik Informatika' : 'Ilmu Komunikasi',
                    'institution' => $no === 4 ? 'SMK Uji Digital' : 'Universitas Uji Nusantara',
                    'mentor_id' => $mentor->id,
                    'team_id' => $team->id,
                    'start_date' => now()->subDays(30)->toDateString(),
                    'end_date' => now()->addDays(60)->toDateString(),
                    'is_active' => true,
                ]);
                $this->akun[] = ['Peserta', $email, $tenant->nama_tenant];

                $this->absensiDanLogbook($intern, $tenant, $namaTim);
            }

            $lowongans[] = Lowongan::updateOrCreate(
                ['team_id' => $team->id, 'judul_lowongan' => ($t === 0 ? 'Magang Pengembang Web' : 'Magang Konten Kreatif') . " {$kota}"],
                [
                    'industri_id' => $industri->id,
                    'posisi_magang' => $t === 0 ? 'Pengembang Web' : 'Konten Kreatif',
                    'divisi' => $namaTim,
                    'deskripsi_pekerjaan' => "Membantu kegiatan {$namaTim} di {$data['nama_tenant']} (data uji).",
                    'requirements' => 'Mahasiswa/siswa aktif; bersedia hadir di kantor.',
                    'kuota_peserta' => 4,
                    'durasi_magang' => 3,
                    'status' => 'dibuka',
                    'status_verifikasi' => 'disetujui',
                ]
            );
        }

        return $lowongans;
    }

    /** Absensi & logbook 5 hari kerja terakhir, dihitung dengan zona waktu balai. */
    private function absensiDanLogbook(Intern $intern, Tenant $tenant, string $namaTim): void
    {
        $hari = Carbon::now($tenant->zona_waktu)->startOfDay();
        $status = ['hadir', 'hadir', 'izin', 'hadir', 'hadir'];

        for ($n = 0; $n < 5; $hari->subDay()) {
            if ($hari->isWeekend()) {
                continue;
            }

            $s = $status[($n + $intern->id) % 5];

            Attendance::updateOrCreate(['intern_id' => $intern->id, 'date' => $hari->toDateString()], [
                'status' => $s,
                'check_in' => $s === 'hadir' ? sprintf('07:%02d:00', 40 + ($n * 3 + $intern->id) % 20) : null,
                'check_out' => $s === 'hadir' ? '16:05:00' : null,
                'note' => $s === 'izin' ? 'Izin keperluan kampus (data uji)' : null,
            ]);

            if ($s === 'hadir') {
                Logbook::updateOrCreate(['intern_id' => $intern->id, 'date' => $hari->toDateString()], [
                    'activity' => "Mengerjakan tugas {$namaTim} hari ke-" . (5 - $n) . ' (data uji).',
                    'approval_status' => 'pending',
                ]);
            }

            $n++;
        }
    }

    private function pengajuan(Institusi $institusi, Lowongan $lowongan, string $kota): void
    {
        $pengajuan = Pengajuan::firstOrCreate(
            ['institusi_id' => $institusi->id, 'lowongan_id' => $lowongan->id],
            [
                'surat_path' => 'pengajuan/contoh-surat-uji.pdf',
                'status' => 'pending',
                'no_surat' => 'UJI/' . strtoupper($kota) . '/2026',
                'start_date' => now()->addDays(14)->toDateString(),
                'end_date' => now()->addDays(104)->toDateString(),
                'keperluan' => 'Praktik Kerja Lapangan',
            ]
        );

        foreach ([['Mahasiswa Uji Satu', 'L'], ['Mahasiswa Uji Dua', 'P']] as $k => [$nama, $jk]) {
            PengajuanDetail::firstOrCreate(
                ['pengajuan_id' => $pengajuan->id, 'nama' => "{$nama} {$kota}"],
                ['email' => 'mhs' . ($k + 1) . '.' . strtolower($kota) . '@uji.test', 'jenis_kelamin' => $jk, 'jurusan' => 'Teknik Informatika']
            );
        }
    }

    private function user(string $email, string $nama, string $role): User
    {
        $user = User::updateOrCreate(['email' => $email], [
            'name' => $nama,
            'password' => Hash::make(self::PASSWORD),
            'role' => $role,
        ]);
        $user->syncRoles([$role]);

        return $user;
    }
}
