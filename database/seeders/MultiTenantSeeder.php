<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Industri;
use App\Models\Institusi;
use App\Models\Intern;
use App\Models\Logbook;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\PengajuanDetail;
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
 * Model: BBLSDM = tenant pusat (pengelola platform, satu-satunya tempat admin_full).
 * Kantor lain = akun INDUSTRI; tiap kantor menjadi tenant sendiri lewat Tenant::untukIndustri().
 *
 * Isi:
 *   - 2 kantor uji: Kantor Uji Jakarta (WIB) dan Kantor Uji Jayapura (WIT). Tiap kantor:
 *     1 akun industri, 2 lowongan, 1 pengajuan dari kampus yang sudah diterima,
 *     2 peserta beserta absensi & logbook 5 hari kerja terakhir.
 *   - 2 akun institusi global (kampus & sekolah).
 *   - Data lama tanpa tenant_id (mis. dari DatabaseSeeder di database baru) dirapikan ke BBLSDM.
 *
 * Aman dijalankan ulang. Semua akun berpassword "password123".
 */
class MultiTenantSeeder extends Seeder
{
    private const PASSWORD = 'password123';

    private const GLOBAL_ROLES = ['super_admin', 'institusi'];

    private const KANTOR_UJI = [
        [
            'slug' => 'jakarta',
            'nama' => 'Kantor Uji Jakarta',
            'kota_kabupaten' => 'Kota Administrasi Jakarta Pusat',
            'alamat' => 'Jl. Uji Coba No. 1, Jakarta Pusat (data uji)',
            'zona_waktu' => 'Asia/Jakarta',
            'peserta' => [['Andi Pratama', 'L'], ['Bella Kusuma', 'P']],
        ],
        [
            'slug' => 'jayapura',
            'nama' => 'Kantor Uji Jayapura',
            'kota_kabupaten' => 'Kota Jayapura',
            'alamat' => 'Jl. Uji Coba No. 2, Jayapura (data uji)',
            'zona_waktu' => 'Asia/Jayapura',
            'peserta' => [['Gita Wonda', 'P'], ['Hendra Kogoya', 'L']],
        ],
    ];

    /** @var array<int, array{0:string,1:string,2:string}> */
    private array $akun = [];

    public function run(): void
    {
        // Seeder tidak perlu broadcast realtime; hindari galat bila Reverb mati.
        config(['broadcasting.default' => 'null']);

        $bblsdm = $this->tenantBblsdm();
        $this->rapikanDataTanpaTenant($bblsdm);

        $institusi = $this->institusiGlobal();

        foreach (self::KANTOR_UJI as $data) {
            $this->kantor($data, $institusi['kampus']);
        }

        $this->command?->info('Tenant: ' . Tenant::orderBy('id')->get()
            ->map(fn ($t) => "{$t->nama_tenant} ({$t->label_zona_waktu})")->implode(', '));
        $this->command?->table(['Akun', 'Email', 'Tenant'], $this->akun);
        $this->command?->info('Password semua akun: ' . self::PASSWORD
            . '. Admin BBLSDM memakai akun yang sudah ada (mis. admin@simagang.com).');
    }

    private function tenantBblsdm(): Tenant
    {
        return Tenant::firstOrCreate(['kode' => Tenant::KODE_PUSAT], [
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

        // Industri BBLSDM = industri pusat (penyelenggara lowongan internal BBLSDM).
        if (! $bblsdm->industri_id) {
            $industriId = DB::table('industris')->where('tenant_id', $bblsdm->id)
                ->where('nama_industri', $bblsdm->nama_tenant)->value('id');
            $bblsdm->update(['industri_id' => $industriId]);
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

    /** Satu kantor uji, mengikuti alur asli: daftar akun industri, isi profil, buka lowongan, terima pengajuan. */
    private function kantor(array $data, Institusi $kampus): void
    {
        $slug = $data['slug'];
        $email = "industri.{$slug}@simagang.test";

        // 1. Akun industri (seperti daftar dari landing page): belum punya tenant.
        $user = $this->user($email, "Admin {$data['nama']}", 'industri');

        // 2. Profil kantor -> tenant sendiri.
        $industri = Industri::withoutGlobalScopes()->updateOrCreate(['user_id' => $user->id], [
            'nama_industri' => $data['nama'],
            'bidang_industri' => 'Pemerintahan',
            'jenis_lembaga' => 'Instansi Pemerintah',
            'alamat_industri' => $data['alamat'],
            'kota_kabupaten' => $data['kota_kabupaten'],
            'email_industri' => $email,
            'nomor_telepon_industri' => '0000-000000',
            'status' => 'disetujui',
            'is_active' => true,
        ]);
        $tenant = Tenant::untukIndustri($industri);
        $tenant->update(['zona_waktu' => $data['zona_waktu']]);
        $this->akun[] = ['Industri (admin kantor)', $email, $tenant->nama_tenant];

        Tenant::runAs($tenant, function () use ($data, $slug, $industri, $kampus, $tenant) {
            // 3. Lowongan (sudah diverifikasi BBLSDM).
            $lowongans = [];
            foreach ([['Magang Pengembang Web', 'Pengembang Web'], ['Magang Konten Kreatif', 'Konten Kreatif']] as [$judul, $posisi]) {
                $lowongans[] = Lowongan::withoutGlobalScopes()->updateOrCreate(
                    ['industri_id' => $industri->id, 'judul_lowongan' => "{$judul} – {$data['nama']}"],
                    [
                        'posisi_magang' => $posisi,
                        'divisi' => $posisi,
                        'deskripsi_pekerjaan' => "Membantu kegiatan {$posisi} di {$data['nama']} (data uji).",
                        'requirements' => 'Mahasiswa/siswa aktif; bersedia hadir di kantor.',
                        'kuota_peserta' => 4,
                        'durasi_magang' => 3,
                        'status' => 'dibuka',
                        'status_verifikasi' => 'disetujui',
                    ]
                );
            }

            // 4. Pengajuan dari kampus ke lowongan pertama, sudah diterima kantor.
            $pengajuan = Pengajuan::firstOrCreate(
                ['institusi_id' => $kampus->id, 'lowongan_id' => $lowongans[0]->id],
                [
                    'surat_path' => 'pengajuan/contoh-surat-uji.pdf',
                    'status' => 'approved',
                    'no_surat' => 'UJI/' . strtoupper($slug) . '/2026',
                    'start_date' => now()->subDays(30)->toDateString(),
                    'end_date' => now()->addDays(60)->toDateString(),
                    'keperluan' => 'Praktik Kerja Lapangan',
                ]
            );

            // 5. Calon dari pengajuan itu menjadi peserta.
            foreach ($data['peserta'] as $i => [$nama, $jk]) {
                $no = $i + 1;
                $emailPeserta = "intern{$no}.{$slug}@simagang.test";

                $detail = PengajuanDetail::firstOrCreate(
                    ['pengajuan_id' => $pengajuan->id, 'email' => $emailPeserta],
                    ['nama' => $nama, 'jenis_kelamin' => $jk, 'jurusan' => 'Teknik Informatika']
                );

                $userPeserta = $this->user($emailPeserta, $nama, 'intern');
                $intern = Intern::updateOrCreate(['user_id' => $userPeserta->id], [
                    'pengajuan_detail_id' => $detail->id,
                    'name' => $nama,
                    'gender' => $jk === 'L' ? 'Laki-laki' : 'Perempuan',
                    'education_level' => 'S1/D4',
                    'major' => 'Teknik Informatika',
                    'institution' => $kampus->nama_institusi,
                    'start_date' => now()->subDays(30)->toDateString(),
                    'end_date' => now()->addDays(60)->toDateString(),
                    'is_active' => true,
                ]);
                $this->akun[] = ['Peserta', $emailPeserta, $tenant->nama_tenant];

                $this->absensiDanLogbook($intern, $tenant);
            }
        });
    }

    /** Absensi & logbook 5 hari kerja terakhir, dihitung dengan zona waktu kantor. */
    private function absensiDanLogbook(Intern $intern, Tenant $tenant): void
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
                    'activity' => 'Kegiatan magang hari ke-' . (5 - $n) . ' (data uji).',
                    'approval_status' => 'pending',
                ]);
            }

            $n++;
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
