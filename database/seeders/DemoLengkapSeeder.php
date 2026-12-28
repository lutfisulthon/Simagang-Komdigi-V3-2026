<?php

namespace Database\Seeders;

use App\Models\ActivityPost;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\CertificateScore;
use App\Models\Channel;
use App\Models\Epic;
use App\Models\FinalReport;
use App\Models\HariLibur;
use App\Models\Industri;
use App\Models\Institusi;
use App\Models\Intern;
use App\Models\Logbook;
use App\Models\Lowongan;
use App\Models\Mentor;
use App\Models\MentorComment;
use App\Models\MicroSkill;
use App\Models\MicroSkillSubmission;
use App\Models\MitraVerification;
use App\Models\Pengajuan;
use App\Models\PengajuanDetail;
use App\Models\PublicChatMember;
use App\Models\PublicChatMessage;
use App\Models\SharingSession;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\TaskComment;
use App\Models\TaskLabel;
use App\Models\Team;
use App\Models\Tenant;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\Workspace;
use App\Services\GroupService;
use App\Services\HolidayService;
use App\Services\MitraVerifikasiService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Data demo semua fitur (khusus lokal, menolak berjalan di produksi).
 *
 *   php artisan db:seed --class=DemoLengkapSeeder
 *
 * Tiga kantor beda zona waktu: BBLSDM (WITA), satu perusahaan (WIB), satu instansi (WIT). Tiap kantor berisi tim,
 * mentor, 7 peserta dengan tahap berbeda, lowongan, pengajuan, absensi, logbook, micro skill, laporan akhir,
 * sertifikat, workspace, chat, sharing session, artikel, hari libur, dan notifikasi. Ditambah mitra yang masih
 * menunggu, ditolak, dan belum mengajukan.
 *
 * BBLSDM memakai mentor dan tim dari DatabaseSeeder (dijalankan otomatis di database kosong). Hanya menambah data:
 * akun dan data yang sudah ada tidak diubah. Aman dijalankan ulang; absensi dan logbook dilengkapi sampai hari ini.
 * Semua akun baru memakai PASSWORD di bawah.
 * Tidak mengirim email, push, atau siaran realtime.
 */
class DemoLengkapSeeder extends Seeder
{
    public const PASSWORD = 'password123';

    private const KANTOR = [
        'makassar' => null, // BBLSDM, memakai kantor pusat yang sudah ada
        'jakarta' => [
            'nama_industri' => 'PT Bank Digital Nusantara', 'bidang_industri' => 'Perbankan & Keuangan', 'jenis_lembaga' => 'swasta',
            'deskripsi_industri' => 'Bank digital yang melayani nasabah ritel dan UMKM lewat aplikasi mobile. Peserta magang terlibat dalam pengembangan produk, keamanan informasi, dan konten edukasi keuangan.',
            'alamat_industri' => 'Jl. Jend. Sudirman No. 12', 'kota_kabupaten' => 'Kota Administrasi Jakarta Selatan',
            'nomor_telepon_industri' => '021-5201200', 'nib' => '9120304050607', 'zona' => 'Asia/Jakarta', 'email' => 'mitra.bank@simagang.test',
            'pimpinan' => ['Hendra Wijaya, S.E., M.M.', 'Kepala Divisi SDM'],
        ],
        'jayapura' => [
            'nama_industri' => 'PT Cenderawasih Media Teknologi', 'bidang_industri' => 'Media & Industri Kreatif', 'jenis_lembaga' => 'swasta',
            'deskripsi_industri' => 'Perusahaan media dan teknologi yang memproduksi konten digital serta membangun situs dan aplikasi untuk pelaku usaha di Papua.',
            'alamat_industri' => 'Jl. Raya Abepura No. 45', 'kota_kabupaten' => 'Kota Jayapura',
            'nomor_telepon_industri' => '0967-581245', 'nib' => '9120708091011', 'zona' => 'Asia/Jayapura', 'email' => 'mitra.media@simagang.test',
            'pimpinan' => ['Yulius Wanggai, S.Kom.', 'Direktur Operasional'],
        ],
    ];

    /** Mentor tiap kantor: [nama, email, tim, jabatan]. Mentor BBLSDM dan timnya sudah ada di DatabaseSeeder/TeamSeeder. */
    private const MENTOR = [
        'makassar' => [
            ['Muhammad Lutfi Sulthon Auliya S.', 'muhammad.lutfi.sulthon.auliya.s@komdigi.com', 'FGA', 'Pranata Komputer'],
            ['Nur Fajriani Hipta', 'nur.fajriani.hipta@komdigi.com', 'TIM Media (DiaPus)', 'Pranata Humas'],
        ],
        'jakarta' => [
            ['Dian Permatasari', 'dian.permatasari@simagang.test', 'Digital Banking', 'Senior Software Engineer'],
            ['Agus Setiawan', 'agus.setiawan@simagang.test', 'Pemasaran Digital', 'Marketing Lead'],
        ],
        'jayapura' => [
            ['Frans Ohee', 'frans.ohee@simagang.test', 'Pengembangan Aplikasi', 'Web Developer'],
            ['Martha Awoitauw', 'martha.awoitauw@simagang.test', 'Produksi Konten', 'Produser Konten'],
        ],
    ];

    /** Nama dan jurusan peserta per kantor; urutannya sama dengan TAHAP. */
    private const PESERTA = [
        'makassar' => [['Arif Maulana', 'Teknik Informatika'], ['Dewi Lestari', 'Sistem Informasi'], ['Fikri Ramdani', 'Multimedia'], ['Intan Permata', 'Ilmu Komunikasi'], ['Yusuf Hidayat', 'Teknik Komputer dan Jaringan'], ['Nabila Zahra', 'Teknik Informatika'], ['Reza Mahendra', 'Rekayasa Perangkat Lunak']],
        'jakarta' => [['Bagas Prakoso', 'Teknik Informatika'], ['Citra Anggraini', 'Sistem Informasi'], ['Galih Saputra', 'Desain Komunikasi Visual'], ['Laras Wulandari', 'Manajemen'], ['Ilham Nugroho', 'Akuntansi'], ['Putri Maharani', 'Ilmu Komputer'], ['Dimas Aditya', 'Multimedia']],
        'jayapura' => [['Yohanes Kambu', 'Teknik Informatika'], ['Maria Rumbiak', 'Sistem Informasi'], ['Markus Wenda', 'Multimedia'], ['Ester Yoku', 'Ilmu Komunikasi'], ['Samuel Imbiri', 'Teknik Komputer dan Jaringan'], ['Ruth Mandacan', 'Teknik Informatika'], ['Daniel Karma', 'Rekayasa Perangkat Lunak']],
    ];

    /** Lowongan tiap kantor: [judul, posisi, indeks mentor, kuota, durasi (bulan), status, verifikasi, dibuat (hari lalu)]. */
    private const LOWONGAN = [
        'makassar' => [
            ['Magang Backend Developer', 'Backend Developer', 0, 4, 3, 'dibuka', 'disetujui', 95], ['Magang Content Creator', 'Content Creator', 1, 3, 3, 'dibuka', 'disetujui', 92],
            ['Magang Data Analyst', 'Data Analyst', 0, 2, 3, 'dibuka', 'pending', 2], ['Magang Fotografer Kegiatan', 'Fotografer', 1, 2, 2, 'dibuka', 'ditolak', 12],
            ['Magang Admin Pelatihan', 'Admin Pelatihan', 1, 5, 2, 'ditutup', 'disetujui', 60], ['Magang Technical Support', 'Technical Support', 0, 3, 3, 'draft', 'pending', 1],
        ],
        'jakarta' => [
            ['Magang Mobile Developer (Flutter)', 'Mobile Developer', 0, 3, 6, 'dibuka', 'disetujui', 90], ['Magang Digital Marketing', 'Digital Marketing', 1, 3, 3, 'dibuka', 'disetujui', 88],
            ['Magang Cyber Security Analyst', 'Security Analyst', 0, 2, 6, 'dibuka', 'pending', 1], ['Magang Admin Operasional', 'Admin Operasional', 1, 4, 2, 'dibuka', 'ditolak', 12],
            ['Magang Quality Assurance', 'QA Tester', 0, 2, 3, 'ditutup', 'disetujui', 45], ['Magang UI/UX Designer', 'UI/UX Designer', 0, 2, 3, 'draft', 'pending', 1],
        ],
        'jayapura' => [
            ['Magang Web Developer', 'Web Developer', 0, 3, 3, 'dibuka', 'disetujui', 91], ['Magang Videografer & Editor', 'Video Editor', 1, 2, 3, 'dibuka', 'disetujui', 89],
            ['Magang Social Media Officer', 'Social Media Officer', 1, 2, 3, 'dibuka', 'pending', 3], ['Magang Customer Experience', 'Customer Service', 1, 5, 2, 'dibuka', 'ditolak', 14],
            ['Magang Graphic Designer', 'Graphic Designer', 1, 2, 2, 'ditutup', 'disetujui', 50], ['Magang Network Engineer', 'Network Engineer', 0, 3, 4, 'draft', 'pending', 1],
        ],
    ];

    /** [mulai, selesai (hari dari sekarang), indeks mentor, asal, laporan akhir, sertifikat terbit (hari dari sekarang)] */
    private const TAHAP = [
        [-45, 45, 0, 'kampus', null, null],
        [-60, 30, 0, 'kampus', 'pending', null],
        [-12, 78, 1, 'sekolah', null, null],
        [-85, 5, 1, 'kampus', 'approved', 5],       // hampir selesai, sertifikat menunggu tanggal terbit
        [-3, 87, null, 'sekolah', null, null],      // belum punya mentor
        [-120, -14, 0, 'kampus', 'approved', -10],  // alumni bersertifikat
        [-110, -4, 1, 'sekolah', 'revisi', null],   // alumni, laporan perlu revisi
    ];

    private const KEGIATAN = [
        'Mempelajari struktur proyek dan alur kerja tim, lalu menyiapkan lingkungan pengembangan di laptop.',
        'Membuat rancangan halaman di Figma dan membahasnya bersama mentor. Dua masukan sudah diterapkan.',
        'Mengerjakan halaman daftar data beserta fitur pencarian dan penyaringan.',
        'Memperbaiki bug validasi pada formulir pendaftaran, kemudian menguji ulang semua kolom isian.',
        'Menyusun dokumentasi penggunaan aplikasi untuk pengguna baru.',
        'Rapat harian tim, lalu memperbarui status tugas di papan kerja.',
        'Menyesuaikan tampilan halaman supaya nyaman dibuka di ponsel.',
        'Merekap data layanan minggu ini dan menyiapkan grafik untuk laporan tim.',
        'Membantu dokumentasi kegiatan pelatihan dan memilih foto untuk publikasi.',
        'Meninjau kode bersama tim dan merapikan bagian yang masih berulang.',
    ];

    /** @var array<int, array{0: string, 1: string}> */
    private array $akun = [];

    private User $admin;

    /** Foto kegiatan yang sudah ada di aplikasi, disalin supaya aslinya tidak ikut terhapus. */
    private const FOTO = 'public/photos-landingpage/';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoLengkapSeeder dibatalkan: tidak boleh dijalankan di produksi.');

            return;
        }

        config(['broadcasting.default' => 'null']);
        $pengirimAsli = Notification::getFacadeRoot();
        Notification::fake(); // observer tidak mengirim apa pun ke akun yang sudah ada

        try {
            $this->isi();
        } finally {
            Notification::swap($pengirimAsli);
        }

        $kantor = User::whereIn('email', array_column($this->akun, 1))->with('tenant')->get()->mapWithKeys(fn ($u) => [$u->email => $u->tenant?->nama_tenant ?? '-']);
        $this->command?->table(['Peran', 'Email', 'Kantor'], array_map(fn ($a) => [...$a, $kantor[$a[1]]], $this->akun));
        $this->command?->info('Password semua akun demo ada di konstanta PASSWORD pada DemoLengkapSeeder.');
    }

    private function isi(): void
    {
        // Database baru: izin belum ada. Bila sudah ada, pengaturan izin yang berlaku dibiarkan.
        if (! Permission::exists()) {
            $this->call(RoleAndPermissionSeeder::class);
        }
        foreach (['super_admin', 'admin_full', 'industri', 'mentor', 'intern', 'institusi'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $pusat = Tenant::pusat() ?? Tenant::create([
            'kode' => Tenant::KODE_PUSAT, 'nama_tenant' => 'BBLSDM Komdigi Makassar', 'logo' => 'vendor/logo_komdigi.png',
            'alamat' => 'Jl. Prof. Dr. Abdurrahman Basalamah II No.25', 'kota_kabupaten' => 'Kota Makassar',
            'nomor_telepon' => '0411-4660084', 'zona_waktu' => 'Asia/Makassar',
        ]);

        // Database kosong: isi dasar yang sama seperti biasanya (admin, mentor, tim, peserta, micro skill).
        if (! User::exists()) {
            Tenant::runAs($pusat, fn () => $this->call([DatabaseSeeder::class, IndustriSeeder::class]));
            Tenant::pusat()->update(['industri_id' => Tenant::industriPusat()?->id]);
            $pusat->refresh();
        }

        $this->admin = User::where('email', 'admin@simagang.com')->first() ?? $this->user('admin@simagang.com', 'Administrator', 'admin_full', $pusat);

        if (! MicroSkill::exists()) {
            $this->call(MicroSkillsSeeder::class);
        }

        $kampus = $this->institusi('kampus@simagang.test', 'Universitas Nusantara Makassar', 'kampus', 'disetujui');
        $sekolah = $this->institusi('sekolah@simagang.test', 'SMK Teknologi Nusantara', 'sekolah', 'disetujui');

        foreach (self::KANTOR as $slug => $profil) {
            [$industri, $tenant] = $profil ? $this->kantorBaru($profil) : [$this->industriPusat($pusat), $pusat];
            Tenant::runAs($tenant, fn () => $this->isiKantor($slug, $tenant, $industri, ['kampus' => $kampus, 'sekolah' => $sekolah]));
        }

        $this->mitraBelumDisetujui();
        $this->notifikasi($this->admin, 'App\Notifications\MitraSubmittedNotification', [
            ['kind' => 'mitra_submitted', 'title' => 'PT Bahari Logistik Nusantara', 'body' => 'Mitra industri menunggu verifikasi.', 'message' => 'Pengajuan verifikasi dari PT Bahari Logistik Nusantara'],
        ]);
    }

    // ── Akun, mitra, dan kantor ──────────────────────────────────────────────

    /** Akun contoh; bila sudah ada, dibiarkan apa adanya (termasuk password yang mungkin sudah diganti). */
    private function user(string $email, string $name, string $role, ?Tenant $tenant = null): User
    {
        $user = User::where('email', $email)->first();

        if (! $user) {
            $user = User::forceCreate([
                'email' => $email, 'name' => $name, 'password' => Hash::make(self::PASSWORD), 'role' => $role,
                'tenant_id' => $tenant?->id,
            ]);
            $user->syncRoles([$role]);
        }

        $this->akun[] = [$role, $email];

        return $user;
    }

    private function institusi(string $email, string $nama, string $jenis, string $status, ?int $diajukan = -130): Institusi
    {
        $user = $this->user($email, 'Admin ' . $nama, 'institusi');
        $mitra = Institusi::firstOrCreate(['user_id' => $user->id], [
            'nama_institusi' => $nama, 'jenis_institusi' => $jenis, 'no_hp' => '0411-' . (400000 + crc32($email) % 400000), 'is_active' => true,
            'nomor_identitas' => $status === 'draf' ? null : ($jenis === 'kampus' ? '091045' : '40312345'),
            'fakultas' => $jenis === 'kampus' ? 'Ilmu Komputer' : null, 'departemen' => $jenis === 'kampus' ? 'Teknik Informatika' : null,
        ]);

        return $this->statusMitra($mitra, $user, $status, $diajukan);
    }

    private function mitraIndustri(string $email, array $profil, string $status, ?int $diajukan = -130): Industri
    {
        $user = $this->user($email, 'Admin ' . $profil['nama_industri'], 'industri');

        $mitra = Industri::withoutGlobalScopes()->firstOrCreate(['user_id' => $user->id], $profil + [
            'email_industri' => $email, 'is_active' => true,
        ]);

        return $this->statusMitra($mitra, $user, $status, $diajukan);
    }

    /**
     * Status awal mitra demo beserta riwayatnya. Ditulis langsung karena tanggalnya harus mundur.
     *
     * @template T of Industri|Institusi
     *
     * @param  T  $mitra
     * @return T
     */
    private function statusMitra(Industri|Institusi $mitra, User $user, string $status, ?int $diajukan): Industri|Institusi
    {
        if (! $mitra->wasRecentlyCreated) {
            return $mitra;
        }

        $ajukan = $diajukan === null ? null : now()->addDays($diajukan);
        $alasan = $status === 'ditolak' ? 'Alamat dan nomor telepon tidak dapat dihubungi. Mohon diperbaiki lalu ajukan ulang.' : null;
        $diputus = in_array($status, ['disetujui', 'ditolak'], true) ? $ajukan->copy()->addDay() : null;

        $mitra->forceFill([
            'status' => $status, 'submitted_at' => $ajukan, 'rejection_reason' => $alasan,
            'reviewed_at' => $diputus, 'reviewed_by' => $diputus ? $this->admin->id : null,
        ])->saveQuietly();

        $catat = fn (string $event, User $pelaku, Carbon $waktu, ?string $note = null, ?array $checks = null) => $mitra->riwayatVerifikasi()
            ->save((new MitraVerification)->forceFill([
                'event' => $event, 'actor_id' => $pelaku->id, 'actor_name' => $pelaku->name, 'note' => $note, 'checks' => $checks,
                'created_at' => $waktu,
            ]));

        if ($ajukan) {
            $catat('diajukan', $user, $ajukan);
        }
        if ($diputus) {
            $catat($status, $this->admin, $diputus, $alasan, $status === 'disetujui'
                ? array_values(MitraVerifikasiService::CHECKLIST[$mitra instanceof Industri ? 'industri' : 'institusi']) : null);
        }

        return $mitra;
    }

    private function mitraBelumDisetujui(): void
    {
        $profil = fn (string $nama, string $bidang, string $alamat, string $telepon, string $nib) => [
            'nama_industri' => $nama, 'bidang_industri' => $bidang, 'jenis_lembaga' => 'swasta', 'alamat_industri' => $alamat,
            'deskripsi_industri' => "{$nama} bergerak di bidang {$bidang} dan ingin membuka kesempatan magang bagi mahasiswa dan siswa SMK.",
            'kota_kabupaten' => 'Kota Makassar', 'nomor_telepon_industri' => $telepon, 'nib' => $nib,
        ];

        $this->mitraIndustri('mitra.logistik@simagang.test', $profil('PT Bahari Logistik Nusantara', 'Logistik & Transportasi', 'Jl. Nusantara Baru No. 8', '0411-361720', '9120101112131'), 'pending', -5);
        $this->mitraIndustri('mitra.percetakan@simagang.test', $profil('CV Sinar Percetakan Sulawesi', 'Percetakan', 'Jl. Veteran Selatan No. 21', '0411-872210', '9120141516171'), 'ditolak', -8);
        $this->mitraIndustri('mitra.tani@simagang.test', ['nib' => null, 'deskripsi_industri' => null] + $profil('PT Anugerah Tani Digital', 'Teknologi Pertanian', 'Jl. Perintis Kemerdekaan KM 10', '0411-585432', ''), 'draf', null);
        $this->institusi('politeknik@simagang.test', 'Politeknik Bahari Makassar', 'kampus', 'pending', -1);
    }

    /** @return array{0: Industri, 1: Tenant} */
    private function kantorBaru(array $profil): array
    {
        ['zona' => $zona, 'email' => $email, 'pimpinan' => $pimpinan] = $profil;
        unset($profil['zona'], $profil['email'], $profil['pimpinan']);

        $industri = $this->mitraIndustri($email, $profil, 'disetujui');
        $baru = ! Tenant::where('industri_id', $industri->id)->exists();
        $tenant = Tenant::untukIndustri($industri);

        if ($baru) {
            $tenant->update([
                'zona_waktu' => $zona,
                'sertifikat_ttd' => $this->tandaTangan("private/sertifikat/{$tenant->id}/demo-ttd.png"),
                'sertifikat_nama_ttd' => $pimpinan[0], 'sertifikat_jabatan_ttd' => $pimpinan[1],
                'surat_ttd' => $this->tandaTangan("private/surat-balasan/{$tenant->id}/demo-ttd.png"),
                'surat_nama_ttd' => $pimpinan[0], 'surat_jabatan_ttd' => $pimpinan[1],
            ]);
        }

        return [$industri, $tenant->refresh()];
    }

    private function industriPusat(Tenant $pusat): Industri
    {
        $industri = Tenant::industriPusat() ?? Industri::withoutGlobalScopes()->create([
            'user_id' => $this->admin->id, 'nama_industri' => $pusat->nama_tenant, 'logo_industri' => 'vendor/logo_komdigi.jpeg',
            'bidang_industri' => 'Teknologi Informasi, Komunikasi dan Digital', 'jenis_lembaga' => 'pemerintah',
            'alamat_industri' => $pusat->alamat, 'kota_kabupaten' => $pusat->kota_kabupaten, 'email_industri' => '-',
            'nomor_telepon_industri' => $pusat->nomor_telepon,
        ]);

        if ($industri->wasRecentlyCreated) {
            $industri->forceFill(['tenant_id' => $pusat->id, 'status' => 'disetujui'])->saveQuietly();
            $pusat->update(['industri_id' => $industri->id]);
        }

        return $industri;
    }

    // ── Isi satu kantor ──────────────────────────────────────────────────────

    /** @param array{kampus: Institusi, sekolah: Institusi} $institusi */
    private function isiKantor(string $slug, Tenant $tenant, Industri $industri, array $institusi): void
    {
        $pengelola = $tenant->kode === Tenant::KODE_PUSAT ? $this->admin : $tenant->pengurus();
        $sekarang = Carbon::now($tenant->zona_waktu);

        $mentors = [];
        foreach (self::MENTOR[$slug] as [$nama, $email, $tim, $jabatan]) {
            $team = Team::firstOrCreate(['tenant_id' => $tenant->id, 'name' => $tim]);
            $user = $this->user($email, $nama, 'mentor', $tenant);
            $mentor = Mentor::firstOrCreate(['user_id' => $user->id], [
                'name' => $nama, 'email' => $email, 'position' => $jabatan, 'phone' => '0812' . (10000000 + crc32($email) % 89999999), 'is_active' => true,
            ]);
            if (! $mentor->team_id) {
                $mentor->update(['team_id' => $team->id]);
            }
            $mentors[] = $mentor;
        }

        $this->hariLibur($tenant, $sekarang, $pengelola);
        $lowongan = $this->lowongan($slug, $industri, $mentors);
        $calon = $this->pengajuan($slug, $lowongan, $institusi, $sekarang);

        $interns = [];
        foreach (self::TAHAP as $i => $tahap) {
            $interns[] = $this->peserta($slug, $i, $tahap, $calon[$i], $mentors, $tenant, $sekarang, $institusi[$tahap[3]]);
        }

        $this->workspace($mentors, $interns, $pengelola);
        $this->chatPublik($pengelola, $mentors, $interns);
        $this->sharingDanArtikel($slug, $tenant, $pengelola, $mentors, $interns, $sekarang);

        $this->notifikasi($mentors[0]->user, 'App\Notifications\InternJoinedTeamNotification', [
            ['kind' => 'intern_joined', 'intern_name' => $interns[0]->name, 'team_name' => $mentors[0]->team->name, 'message' => "Intern baru {$interns[0]->name} masuk tim {$mentors[0]->team->name}", 'intern_id' => $interns[0]->id, 'team_id' => $mentors[0]->team_id],
        ]);
        $this->notifikasi($pengelola, 'App\Notifications\InternWithoutMentorNotification', [
            ['kind' => 'intern_without_mentor', 'intern_name' => $interns[4]->name, 'message' => "Intern aktif {$interns[4]->name} belum punya mentor", 'intern_id' => $interns[4]->id],
        ]);
    }

    /** Kantor WIB tetap masuk pada libur resmi terdekat; semua kantor punya satu libur sendiri. */
    private function hariLibur(Tenant $tenant, Carbon $sekarang, User $pengelola): void
    {
        if (HariLibur::where('tenant_id', $tenant->id)->where('keterangan', 'Rapat kerja tahunan')->exists()) {
            return;
        }

        $tandai = fn (Carbon $tgl, string $jenis, string $ket) => HariLibur::firstOrCreate(
            ['tenant_id' => $tenant->id, 'tanggal' => $tgl->toDateString()],
            ['jenis' => $jenis, 'keterangan' => $ket, 'created_by' => $pengelola->id]
        );

        if ($tenant->zona_waktu === 'Asia/Jakarta') {
            for ($d = $sekarang->copy()->subDays(20)->startOfDay(), $n = 0; $n < 30; $n++, $d->addDay()) {
                if (! $d->isWeekend() && HolidayService::isHoliday($d, $tenant->id)) {
                    $tandai($d, HariLibur::MASUK, 'Tetap masuk, layanan nasabah berjalan');
                    break;
                }
            }
        }

        $d = $sekarang->copy()->startOfDay()->addDays(10);
        while (HolidayService::isHoliday($d, $tenant->id)) {
            $d->addDay();
        }
        $tandai($d, HariLibur::LIBUR, 'Rapat kerja tahunan');
    }

    /** @return array<int, Lowongan> lowongan yang dibuka */
    private function lowongan(string $slug, Industri $industri, array $mentors): array
    {
        $hasil = [];
        foreach (self::LOWONGAN[$slug] as [$judul, $posisi, $m, $kuota, $durasi, $status, $verifikasi, $hariLalu]) {
            $divisi = $mentors[$m]->team->name;
            $lowongan = Lowongan::firstOrCreate(['industri_id' => $industri->id, 'judul_lowongan' => $judul], [
                'team_id' => $mentors[$m]->team_id, 'posisi_magang' => $posisi, 'divisi' => $divisi,
                'deskripsi_pekerjaan' => "Peserta magang akan bergabung dengan tim {$divisi} di {$industri->nama_industri} dan terlibat langsung dalam pekerjaan harian sebagai {$posisi}, didampingi mentor dari tim.",
                'requirements' => "Mahasiswa atau siswa aktif jurusan terkait\nMemahami dasar-dasar bidang {$posisi}\nMampu bekerja dalam tim dan berkomunikasi dengan baik\nBersedia magang minimal {$durasi} bulan",
                'fasilitas' => "Sertifikat magang\nMentor pendamping\nRuang kerja dan akses internet",
                'kuota_peserta' => $kuota, 'durasi_magang' => $durasi, 'status' => $status, 'status_verifikasi' => $verifikasi,
            ]);
            $this->mundurkan($lowongan, $hariLalu);
            $hasil[] = $lowongan;
        }

        return array_slice($hasil, 0, 2);
    }

    /** Tanggal dibuat bervariasi supaya urutan di daftar terlihat wajar. Data yang sudah ada tidak disentuh. */
    private function mundurkan(\Illuminate\Database\Eloquent\Model $model, int $hariLalu): void
    {
        if ($model->wasRecentlyCreated) {
            $waktu = now()->subDays($hariLalu)->subMinutes($model->id * 7 % 240);
            DB::table($model->getTable())->where('id', $model->id)->update(['created_at' => $waktu, 'updated_at' => $waktu]);
        }
    }

    /**
     * Satu pengajuan diterima per rombongan peserta, ditambah pengajuan menunggu, revisi, dan ditolak.
     *
     * @return array<int, PengajuanDetail> calon per urutan TAHAP
     */
    private function pengajuan(string $slug, array $lowongan, array $institusi, Carbon $sekarang): array
    {
        $kode = ['makassar' => 'KOM', 'jakarta' => 'BDN', 'jayapura' => 'CMT'][$slug];
        $nomor = fn (int $n, string $asal) => sprintf('%03d/%s/%s/%d', $n + strlen($slug) * 10, $asal === 'kampus' ? 'UNM-FIK' : 'SMK-TN', $kode, now()->year);
        $kantor = Tenant::current()->nama_tenant;
        $buat = function (string $no, string $asal, int $l, string $status, array $calon, int $mulai, int $selesai, int $hariLalu, ?string $catatan = null) use ($lowongan, $institusi, $sekarang, $kantor) {
            $p = Pengajuan::firstOrCreate(['no_surat' => $no], [
                'institusi_id' => $institusi[$asal]->id, 'lowongan_id' => $lowongan[$l]->id, 'status' => $status, 'admin_note' => $catatan,
                'surat_path' => Str::after($this->pdf('private/surat_magang/demo-' . Str::slug(str_replace('/', '-', $no)) . '.pdf', 'Surat Pengantar Magang', [
                    "Nomor: {$no}", "Kepada Yth. Pimpinan {$kantor}", '', 'Dengan hormat,', "Melalui surat ini {$institusi[$asal]->nama_institusi} mengajukan permohonan magang",
                    'bagi peserta didik kami berikut:', ...array_map(fn ($c, $i) => ($i + 1) . ". {$c[0]} ({$c[3]})", $calon, array_keys($calon)), '', 'Atas perhatian dan kerja samanya kami ucapkan terima kasih.',
                ]), 'private/'),
                'tujuan_surat' => "Pimpinan {$kantor}", 'keperluan' => 'Praktik Kerja Lapangan',
                'start_date' => $sekarang->copy()->addDays($mulai)->toDateString(), 'end_date' => $sekarang->copy()->addDays($selesai)->toDateString(),
            ]);

            $this->mundurkan($p, $hariLalu);

            return array_map(fn (array $c) => PengajuanDetail::firstOrCreate(['pengajuan_id' => $p->id, 'email' => $c[1]], [
                'nama' => $c[0], 'no_telp' => '0812' . (10000000 + crc32($c[1]) % 89999999), 'jenis_kelamin' => $c[2], 'jurusan' => $c[3],
                'soft_skill' => 'Komunikasi, kerja sama tim', 'hard_skill' => 'Microsoft Office, Canva, dasar pemrograman',
            ]), $calon);
        };

        $hasil = [];
        foreach (self::TAHAP as $i => [$mulai, $selesai, , $asal]) {
            [$nama, $jurusan] = self::PESERTA[$slug][$i];
            $hasil[$i] = $buat($nomor($i + 1, $asal), $asal, $i % 2, 'approved', [[$nama, $this->email($nama), $i % 2 ? 'P' : 'L', $jurusan]], $mulai, $selesai, 10 - $mulai)[0];
        }

        $calon = [
            'makassar' => ['Aulia Rahman', 'Salsabila Putri', 'Wahyu Kurniawan', 'Rina Amalia'],
            'jakarta' => ['Farhan Akbar', 'Nadya Kirana', 'Rizal Firmansyah', 'Tiara Kusuma'],
            'jayapura' => ['Stevanus Mandowen', 'Yuliana Wospakrik', 'Petrus Ayomi', 'Naomi Sawaki'],
        ][$slug];
        $orang = fn (int $k, string $jurusan) => [$calon[$k], $this->email($calon[$k]), $k % 2 ? 'P' : 'L', $jurusan];
        $buat($nomor(11, 'kampus'), 'kampus', 0, 'pending', [$orang(0, 'Teknik Informatika'), $orang(1, 'Sistem Informasi')], 14, 104, 1);
        $buat($nomor(12, 'sekolah'), 'sekolah', 1, 'revised', [$orang(2, 'Multimedia')], 14, 104, 3, 'Mohon lampirkan surat yang sudah ditandatangani kepala sekolah.');
        $buat($nomor(13, 'kampus'), 'kampus', 1, 'rejected', [$orang(3, 'Ilmu Komunikasi')], 7, 97, 9, 'Mohon maaf, kuota pada periode ini sudah penuh.');

        return $hasil;
    }

    private function peserta(string $slug, int $i, array $tahap, PengajuanDetail $calon, array $mentors, Tenant $tenant, Carbon $sekarang, Institusi $asal): Intern
    {
        [$mulai, $selesai, $m, , $laporan, $terbit] = $tahap;
        [$nama, $jurusan] = self::PESERTA[$slug][$i];
        $user = $this->user($this->email($nama), $nama, 'intern', $tenant);
        $mentor = $m === null ? null : $mentors[$m];

        $intern = Intern::firstOrCreate(['user_id' => $user->id], [
            'pengajuan_detail_id' => $calon->id, 'gender' => $i % 2 ? 'Perempuan' : 'Laki-laki',
            'education_level' => $asal->jenis_institusi === 'kampus' ? 'S1/D4' : 'SMA/SMK', 'major' => $jurusan,
            'phone' => $calon->no_telp, 'institution' => $asal->nama_institusi, 'purpose' => 'Praktik Kerja Lapangan',
            'mentor_id' => $mentor?->id, 'team_id' => $mentor?->team_id, 'is_active' => $selesai >= 0,
            'start_date' => $sekarang->copy()->addDays($mulai)->toDateString(), 'end_date' => $sekarang->copy()->addDays($selesai)->toDateString(),
            'soft_skill' => 'Komunikasi, kerja sama tim', 'hard_skill' => 'Microsoft Office, Canva, dasar pemrograman',
        ]);

        $this->absensiDanLogbook($intern, $i, $mentor, $tenant, $sekarang);
        $this->microSkill($intern, $i);

        if ($laporan) {
            $this->laporan($intern, $laporan, $terbit, $sekarang);
        }

        return $intern;
    }

    /** Hari kerja 35 hari terakhir (atau akhir masa magang), menurut kalender dan zona waktu kantor. */
    private function absensiDanLogbook(Intern $intern, int $i, ?Mentor $mentor, Tenant $tenant, Carbon $sekarang): void
    {
        $hariIni = $sekarang->toDateString();
        $akhir = min($hariIni, $intern->end_date->toDateString());
        $awal = max($intern->start_date->toDateString(), Carbon::parse($akhir)->subDays(35)->toDateString());
        $fotoLogbook = array_map(fn ($foto, $k) => $this->salin(self::FOTO . $foto, "private/logbook-photos/demo-" . Str::slug($intern->name) . "-{$k}.jpg"), ['diskusi.jpeg', 'diskusi02.jpeg'], [1, 2]);

        for ($tgl = Carbon::parse($awal), $n = 0; $tgl->toDateString() <= $akhir; $tgl->addDay()) {
            if (HolidayService::isHoliday($tgl, $tenant->id)) {
                continue;
            }

            $n++;
            $tanggal = $tgl->toDateString();
            $adalahHariIni = $tanggal === $hariIni;

            // Hari ini: sebagian peserta sengaja belum absen, dan belum ada yang pulang.
            if ($adalahHariIni && ($i % 3 === 2 || $sekarang->hour < 8)) {
                continue;
            }

            $status = $adalahHariIni ? 'hadir' : ([4 => 'izin', 9 => 'sakit', 13 => 'alfa'][($n + $i * 3) % 17] ?? 'hadir');
            $berkas = in_array($status, ['izin', 'sakit'], true);
            $menit = ($n * 7 + $i * 11) % 45;

            Attendance::firstOrCreate(['intern_id' => $intern->id, 'date' => $tanggal], [
                'status' => $status,
                'check_in' => $status === 'hadir' ? sprintf('%02d:%02d:00', $menit > 35 ? 8 : 7, $menit > 35 ? $menit - 30 : 25 + $menit % 35) : null,
                'check_out' => $status === 'hadir' && ! $adalahHariIni ? sprintf('16:%02d:00', 5 + $menit) : null,
                'note' => ['izin' => 'Mengikuti ujian di kampus/sekolah.', 'sakit' => 'Demam, disarankan istirahat oleh dokter.'][$status] ?? null,
                'document_path' => $berkas ? $this->pdf("private/attendance-documents/demo-" . Str::slug($intern->name) . "-{$tanggal}.pdf", 'Surat Keterangan ' . ucfirst($status), [
                    "Nama: {$intern->name}", "Asal: {$intern->institution}", "Tanggal: {$tgl->locale('id')->translatedFormat('j F Y')}", '',
                    $status === 'sakit' ? 'Yang bersangkutan perlu beristirahat pada tanggal tersebut.' : 'Yang bersangkutan mengikuti kegiatan akademik pada tanggal tersebut.',
                ]) : null,
                'document_status' => $berkas ? ['approved', 'pending', 'rejected'][($n + $i) % 3] : null,
                'admin_note' => $berkas && ($n + $i) % 3 === 2 ? 'Surat belum bertanda tangan.' : null,
            ]);

            if ($status !== 'hadir') {
                continue;
            }

            $disetujui = $mentor && $tgl->diffInDays($sekarang) > 4;
            $logbook = Logbook::firstOrCreate(['intern_id' => $intern->id, 'date' => $tanggal], [
                'activity' => self::KEGIATAN[($n + $i) % count(self::KEGIATAN)], 'photo_path' => $n % 3 ? null : $fotoLogbook[intdiv($n, 3) % 2],
                'approval_status' => $disetujui ? 'approved' : 'pending',
                'approved_by' => $disetujui ? $mentor->id : null, 'approved_at' => $disetujui ? $tgl->copy()->setTime(16, 30) : null,
                'approval_note' => $disetujui && $n % 5 === 0 ? 'Kerja bagus, lanjutkan.' : null,
            ]);

            if ($logbook->wasRecentlyCreated && $mentor && $n % 6 === 0) {
                MentorComment::create(['mentor_id' => $mentor->id, 'logbook_id' => $logbook->id, 'comment' => ['Mohon detailkan hasil yang dicapai.', 'Sudah sesuai target hari ini.', 'Kerja bagus, lanjutkan.'][$intern->id % 3]]);
            }
        }
    }

    private function microSkill(Intern $intern, int $i): void
    {

        $daftar = MicroSkill::orderBy('id')->skip($i * 2)->take(3 + $i * 2)->pluck('judul_micro');
        $foto = $this->buktiMicroSkill("private/micro-skills/demo-" . Str::slug($intern->name) . ".jpg", $intern->name, (string) $daftar->first());

        foreach ($daftar as $k => $judul) {
            $waktu = min(now(), $intern->start_date->copy()->addDays(1 + $k));
            MicroSkillSubmission::firstOrCreate(['intern_id' => $intern->id, 'title' => $judul], [
                'description' => 'Menyelesaikan pelatihan mandiri dan mengunggah sertifikatnya.', 'photo_path' => $foto,
                'status' => 'approved', 'submitted_at' => $waktu, 'reviewed_at' => $waktu,
            ]);
        }
    }

    private function laporan(Intern $intern, string $keadaan, ?int $terbit, Carbon $sekarang): void
    {
        $disetujui = $keadaan === 'approved';
        $dikirim = min(now()->subDay(), $intern->end_date->copy()->subDays(3));
        $laporan = FinalReport::firstOrCreate(['intern_id' => $intern->id], [
            'file_path' => Str::after($this->pdf("private/final-reports/demo-laporan-" . Str::slug($intern->name) . ".pdf", 'Laporan Akhir Magang', [
                "Nama: {$intern->name}", "Asal: {$intern->institution}", "Jurusan: {$intern->major}", "Tempat magang: " . Tenant::current()->nama_tenant, '',
                'Ringkasan', 'Selama magang peserta terlibat dalam pekerjaan harian tim, mulai dari merancang tampilan,', 'mengerjakan fitur, menguji hasil, sampai menyusun dokumentasi.',
            ]), 'private/'),
            'file_name' => 'Laporan Akhir ' . $intern->name . '.pdf', 'activities' => [['description' => self::KEGIATAN[1]], ['description' => self::KEGIATAN[2]]],
            'project_links' => [], 'submitted_at' => $dikirim, 'include_task_recap' => true,
            'status' => $keadaan === 'revisi' ? 'rejected' : $keadaan, 'needs_revision' => $keadaan === 'revisi',
            'grade' => $disetujui ? 'A' : null, 'score' => $disetujui ? 90 : null,
            'admin_note' => $keadaan === 'revisi' ? 'Lengkapi bab hasil kegiatan dan lampiran.' : null,
        ]);

        if ($disetujui) {
            Testimonial::firstOrCreate(['final_report_id' => $laporan->id, 'intern_id' => $intern->id], [
                'testimony' => ['Simagang memudahkan saya mencatat logbook dan absensi. Mentor juga cepat memberi masukan, jadi pekerjaan terasa terarah.', 'Selama magang saya belajar bekerja dalam tim dan menyelesaikan proyek nyata. Laporan akhir dan sertifikat bisa diurus di satu tempat.'][$intern->id % 2],
            ]);
        }

        if ($terbit !== null && ! Certificate::where('intern_id', $intern->id)->exists()) {
            $sertifikat = Certificate::create([
                'intern_id' => $intern->id, 'certificate_number' => Certificate::nomorBaru(),
                'issue_date' => $sekarang->copy()->addDays($terbit)->toDateString(),
            ]);
            $sertifikat->forceFill(['notified_at' => now()])->save(); // data contoh tidak dikabarkan lewat email
            CertificateScore::create([
                'certificate_id' => $sertifikat->id, 'discipline_attendance' => 86 + $intern->id % 9, 'responsibility' => 90, 'teamwork_communication' => 84 + $intern->id % 11,
                'technical_skill' => 91, 'work_ethic' => 93, 'initiative_creativity' => 87,
                'micro_skill' => MicroSkillSubmission::where('intern_id', $intern->id)->where('status', 'approved')->count(),
            ]);
        }
    }

    // ── Workspace ────────────────────────────────────────────────────────────

    /** Workspace tim, Space, dan #pengumuman sudah dibuat observer saat peserta dibuat. */
    private function workspace(array $mentors, array $interns, User $pengelola): void
    {
        [$mentor, $mentor2] = [$mentors[0]->user, $mentors[1]->user];

        if (! Workspace::where('type', 'group')->where('mentor_user_id', $mentor->id)->where('name', 'Portal Layanan')->exists()) {
            $kelompok = app(GroupService::class)->create($mentor, [
                'name' => 'Portal Layanan', 'color' => GroupService::COLORS[2], 'description' => 'Membangun portal layanan yang mudah dipakai masyarakat.',
            ], [$interns[0]->id, $interns[1]->id]);
            $this->papanSprint($kelompok, $mentors[0], [$interns[0], $interns[1]]);
        }

        foreach ([2, 3] as $i) {
            $space = Workspace::where('type', 'intern')->where('intern_id', $interns[$i]->id)->first();
            if ($space && ! $space->tasks()->exists()) {
                $this->tugas($space, $mentors[1], [$interns[$i]], [
                    ['Membuat desain poster kegiatan', 'done', 'medium', -6], ['Menulis naskah video pendek', 'review', 'high', 1],
                    ['Mengunggah dokumentasi kegiatan', 'in_progress', 'urgent', -2], ['Menyusun kalender konten', 'todo', 'low', 7],
                ]);
                $this->pesan($space->channels()->where('type', 'direct')->first(), [
                    [$mentor2, 'Halo, silakan mulai dari poster dulu ya.'], [$interns[$i]->user, 'Baik. Hasilnya saya kirim lewat tugas, ya.'],
                ]);
            }
        }

        $this->pesan(Channel::where('type', 'team')->whereHas('workspace', fn ($w) => $w->where('type', 'team')->where('team_id', $mentors[0]->team_id))->first(), [
            [$mentor, 'Rapat mingguan hari Senin pukul 09.00 di ruang rapat.'],
            [$interns[0]->user, 'Siap. Saya siapkan catatan progresnya.'],
            [$interns[1]->user, 'Siap, terima kasih infonya.'],
        ], sematkanPertama: true);

        $pengumuman = Channel::whereNull('workspace_id')->where('type', 'announcement')->where('tenant_id', $mentors[0]->tenant_id)->first();
        $this->pesan($pengumuman, [[$pengelola, 'Logbook wajib diisi setiap hari kerja sebelum pukul 17.00.']], sematkanPertama: true);
    }

    /** @param array<int, Intern> $anggota */
    private function papanSprint(Workspace $kelompok, Mentor $mentor, array $anggota): void
    {
        $epics = [];
        foreach ([['Antarmuka', '#2563eb'], ['Data', '#15803d']] as [$nama, $warna]) {
            $epics[] = Epic::create(['workspace_id' => $kelompok->id, 'name' => $nama, 'color' => $warna])->id;
        }

        $lama = Sprint::create([
            'workspace_id' => $kelompok->id, 'name' => 'Sprint 1', 'goal' => 'Rancangan awal portal', 'status' => Sprint::COMPLETED,
            'start_date' => now()->subDays(21), 'end_date' => now()->subDays(8), 'leader_intern_id' => $anggota[0]->id, 'completed_at' => now()->subDays(8),
            'closed_total_tasks' => 2, 'closed_done_tasks' => 2, 'closed_total_points' => 6, 'closed_done_points' => 6,
        ]);
        $aktif = Sprint::create([
            'workspace_id' => $kelompok->id, 'name' => 'Sprint 2', 'goal' => 'Halaman utama dan formulir layanan siap diuji', 'status' => Sprint::ACTIVE,
            'start_date' => now()->subDays(7), 'end_date' => now()->addDays(7), 'leader_intern_id' => $anggota[1]->id,
        ]);

        $this->tugas($kelompok, $mentor, $anggota, [['Wawancara kebutuhan pengguna', 'done', 'high', -12], ['Membuat wireframe portal', 'done', 'medium', -9]], $lama, $epics);
        $this->tugas($kelompok, $mentor, $anggota, [
            ['Membuat halaman utama', 'done', 'high', -1], ['Membuat formulir layanan', 'review', 'high', 1], ['Validasi isian formulir', 'revision', 'urgent', 2],
            ['Menyusun tabel data layanan', 'in_progress', 'medium', -1], ['Uji tampilan di ponsel', 'todo', 'low', 5],
        ], $aktif, $epics);
        $this->tugas($kelompok, $mentor, $anggota, [['Integrasi notifikasi email', 'todo', 'low', null], ['Menulis panduan pengguna', 'todo', 'medium', null]], null, $epics);

        $this->pesan($kelompok->channels()->where('type', 'team')->first(), [
            [$mentor->user, 'Sprint 2 dimulai. Fokus ke halaman utama dan formulir.'],
            [$anggota[1]->user, 'Siap. Formulir sudah masuk tahap review.'],
            [$anggota[0]->user, 'Tabel data saya selesaikan hari ini.'],
        ], sematkanPertama: true);
    }

    /**
     * @param  array<int, Intern>  $anggota
     * @param  array<int, array{0: string, 1: string, 2: string, 3: ?int}>  $daftar  judul, status, prioritas, deadline (hari dari sekarang)
     * @param  array<int, int>  $epics
     */
    private function tugas(Workspace $ws, Mentor $mentor, array $anggota, array $daftar, ?Sprint $sprint = null, array $epics = []): void
    {
        $label = TaskLabel::firstOrCreate(['team_id' => $mentor->team_id, 'name' => 'prioritas tim'], ['color' => '#b45309']);
        $nomor = (int) Task::withTrashed()->where('workspace_id', $ws->id)->max('number');

        foreach ($daftar as $k => [$judul, $status, $prioritas, $deadline]) {
            $selesai = $status === 'done';
            $orang = $anggota[$k % count($anggota)];
            $due = $deadline === null ? null : now()->addDays($deadline)->setTime(16, 0);
            $task = Task::create([
                'workspace_id' => $ws->id, 'sprint_id' => $sprint?->id, 'epic_id' => $epics ? $epics[$k % count($epics)] : null, 'number' => ++$nomor,
                'title' => $judul, 'description' => "{$judul} sesuai hasil diskusi tim. Catat kendala di komentar supaya bisa dibahas saat rapat harian.", 'status' => $status, 'priority' => $prioritas,
                'story_points' => $epics ? 3 : null, 'created_by' => $mentor->user_id, 'start_at' => now()->subDays(max(1, 3 - ($deadline ?? 0))), 'due_at' => $due,
                'completed_at' => $selesai ? $due->copy()->subHours(5) : null, 'overdue_at' => ! $selesai && $due?->isPast() ? $due : null,
                'position' => $k, 'rank' => $k + 1, 'score' => $selesai ? 85 + $k : null,
                'feedback' => ['done' => 'Rapi dan sesuai kebutuhan.', 'revision' => 'Pesan kesalahan belum muncul di semua kolom.'][$status] ?? null,
                'result_links' => null,
            ]);

            $task->assignees()->attach($orang->id);
            $task->labels()->attach($label->id);
            $task->checklistItems()->createMany([
                ['content' => 'Pelajari kebutuhan', 'is_done' => $status !== 'todo', 'position' => 0],
                ['content' => 'Kerjakan dan kirim hasil', 'is_done' => $selesai || $status === 'review', 'position' => 1],
            ]);
            TaskActivity::create(['task_id' => $task->id, 'user_id' => $mentor->user_id, 'action' => 'created', 'meta' => ['status' => 'todo']]);

            if ($status !== 'todo') {
                TaskActivity::create(['task_id' => $task->id, 'user_id' => $orang->user_id, 'action' => 'status_changed', 'meta' => ['from' => 'todo', 'to' => $status]]);
                TaskComment::create(['task_id' => $task->id, 'user_id' => $orang->user_id, 'body' => 'Sudah saya mulai, nanti saya kabari kalau ada kendala.']);
            }
        }
    }

    /** @param array<int, array{0: User, 1: string}> $isi */
    private function pesan(?Channel $channel, array $isi, bool $sematkanPertama = false): void
    {
        if (! $channel || $channel->messages()->where('body', $isi[0][1])->exists()) {
            return;
        }

        foreach ($isi as $k => [$user, $body]) {
            $pesan = $channel->messages()->create(['user_id' => $user->id, 'body' => $body, 'is_pinned' => $sematkanPertama && $k === 0]);
            if ($k === 0 && isset($isi[1])) {
                DB::table('message_reactions')->insert(['message_id' => $pesan->id, 'user_id' => $isi[1][0]->id, 'emoji' => '👍', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    // ── Chat Publik, sharing session, artikel, notifikasi ────────────────────

    private function chatPublik(User $pengelola, array $mentors, array $interns): void
    {
        $isi = [
            [$mentors[0]->user, 'Selamat pagi semua, jangan lupa absen masuk ya.', 'sematkan'],
            [$interns[0]->user, 'Pagi! Sudah absen.', null], [$interns[2]->user, 'Ada yang tahu ruang sharing session besok?', null],
            [$interns[1]->user, 'Di ruang rapat lantai 2.', null], [$interns[3]->user, 'Jual pulsa murah, cek profil saya ya kak', 'sembunyikan'],
            [$mentors[1]->user, 'Mohon gunakan ruang ini untuk keperluan magang.', null], [$interns[2]->user, 'Terima kasih infonya!', null],
        ];

        if (PublicChatMessage::where('user_id', $mentors[0]->user_id)->where('text', $isi[0][1])->exists()) {
            return;
        }

        foreach ($isi as $k => [$user, $text, $aksi]) {
            $waktu = now()->subMinutes((count($isi) - $k) * 12);
            $pesan = (new PublicChatMessage)->forceFill([
                'tenant_id' => $mentors[0]->tenant_id, 'user_id' => $user->id, 'text' => $text, 'created_at' => $waktu, 'updated_at' => $waktu,
                'pinned_at' => $aksi === 'sematkan' ? $waktu : null, 'pinned_until' => $aksi === 'sematkan' ? now()->addDays(7) : null,
                'hidden_at' => $aksi === 'sembunyikan' ? now() : null, 'hidden_by' => $aksi === 'sembunyikan' ? $pengelola->id : null,
            ]);
            $pesan->save();
            PublicChatMember::updateOrCreate(['user_id' => $user->id], ['last_read_id' => $pesan->id, 'last_active_at' => $waktu]);
        }
    }

    private function sharingDanArtikel(string $slug, Tenant $tenant, User $pengelola, array $mentors, array $interns, Carbon $sekarang): void
    {
        foreach ([[-14, 'Dasar Keamanan Akun Digital'], [0, 'Mengenal Git untuk Kerja Tim'], [6, 'Menulis Laporan Magang yang Baik']] as $k => [$hari, $judul]) {
            SharingSession::firstOrCreate(['tenant_id' => $tenant->id, 'title' => $judul], [
                'created_by' => $pengelola->id, 'speaker_user_id' => $interns[$k]->user_id, 'moderator_user_id' => $interns[3 - $k]->user_id,
                'session_date' => $sekarang->copy()->addDays($hari)->toDateString(), 'start_time' => '10:00:00', 'location' => 'Ruang Rapat Lantai 2',
                'description' => "Sesi berbagi mingguan peserta magang {$tenant->nama_tenant}. Peserta membahas {$judul} disertai contoh dan tanya jawab.",
                'documentation_photo' => $hari < 0 ? Str::after($this->salin(self::FOTO . ['makassar' => 'sharingsession01.jpeg', 'jakarta' => 'sharingsession03.jpeg', 'jayapura' => 'sharingsession04.jpeg'][$slug], "public/sharing-documentations/demo-{$slug}.jpg"), 'public/') : null,
            ])->forceFill(['tenant_id' => $tenant->id])->saveQuietly();
        }

        $artikel = [
            'makassar' => [['Workshop Literasi Digital di BBLSDM Komdigi Makassar', 'fotobersama.png'], ['Senam Pagi Bersama Peserta Magang', 'senampagi.jpeg'], ['Persiapan Pameran Karya Peserta Magang', 'diskusi.jpeg']],
            'jakarta' => [['Peserta Magang Belajar Keamanan Transaksi Digital', 'diskusi02.jpeg'], ['Belajar Menyusun Riset Pengguna Bersama Tim Produk', 'diskusi.jpeg'], ['Rencana Kelas Karier Bulan Depan', 'sharingsession02.jpg']],
            'jayapura' => [['Peserta Magang Produksi Video Profil UMKM Papua', 'sharingsession04.jpeg'], ['Berbagi Cerita Membangun Situs Usaha Lokal', 'sharingsession03.jpeg'], ['Agenda Pelatihan Fotografi Produk', 'diskusi02.jpeg']],
        ][$slug];

        foreach ($artikel as $k => [$judul, $foto]) {
            [$terbit, $hari] = [[true, -5], [true, -12], [false, 3]][$k];
            ActivityPost::firstOrCreate(['slug' => Str::slug($judul)], [
                'created_by' => $pengelola->id, 'title' => $judul, 'type' => 'artikel', 'author_name' => $mentors[$k % 2]->name, 'editor_name' => $pengelola->name,
                'thumbnail' => Str::after($this->salin(self::FOTO . $foto, "public/activity-posts/demo-{$slug}-{$k}." . pathinfo($foto, PATHINFO_EXTENSION)), 'public/'),
                'excerpt' => "Kegiatan peserta magang di {$tenant->nama_tenant} bersama para mentor.",
                'content' => "<p>{$tenant->nama_tenant} kembali mengajak peserta magang mengikuti kegiatan bersama mentor. Kegiatan ini menjadi ruang belajar sekaligus mempererat kerja sama antar tim.</p>"
                    . '<p>Peserta dibagi ke dalam beberapa kelompok kecil, berdiskusi, lalu memaparkan hasilnya. Mentor memberi masukan langsung supaya materi bisa diterapkan di pekerjaan sehari-hari.</p>'
                    . "<p>\"Kami ingin peserta pulang membawa pengalaman yang benar-benar terpakai,\" ujar {$mentors[0]->name}.</p>",
                'published_at' => $sekarang->copy()->addDays($hari)->toDateString(), 'is_published' => $terbit,
            ]);
        }
    }

    /** @param array<int, array<string, mixed>> $daftar */
    private function notifikasi(User $user, string $type, array $daftar): void
    {
        foreach ($daftar as $data) {
            if (! $user->notifications()->where('type', $type)->where('data->message', $data['message'])->exists()) {
                $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => $type, 'data' => $data]);
            }
        }
    }

    // ── Berkas contoh (nama berawalan demo-, tidak ikut Git) ─────────────────

    private function siapkan(string $path): ?string
    {
        $penuh = storage_path('app/' . $path);
        File::ensureDirectoryExists(dirname($penuh));

        return File::exists($penuh) ? null : $penuh;
    }

    private function email(string $nama): string
    {
        return Str::slug($nama, '.') . '@example.com';
    }

    /** Salinan foto kegiatan yang sudah ada di aplikasi. Mengembalikan $path. */
    private function salin(string $asal, string $path): string
    {
        if ($penuh = $this->siapkan($path)) {
            File::copy(base_path('storage/app/' . $asal), $penuh);
        }

        return $path;
    }

    /** Bukti pelatihan berbentuk sertifikat sederhana. */
    private function buktiMicroSkill(string $path, string $nama, string $judul): string
    {
        if ($penuh = $this->siapkan($path)) {
            [$tebal, $biasa] = [base_path('storage/app/fonts/Poppins-Bold.ttf'), base_path('storage/app/fonts/Poppins-Regular.ttf')];
            $g = imagecreatetruecolor(1200, 840);
            $biru = imagecolorallocate($g, 29, 78, 216);
            $abu = imagecolorallocate($g, 71, 85, 105);
            imagefill($g, 0, 0, imagecolorallocate($g, 255, 255, 255));
            imagefilledrectangle($g, 0, 0, 1200, 24, $biru);
            imagefilledrectangle($g, 0, 816, 1200, 840, $biru);
            imagesetthickness($g, 2);
            imagerectangle($g, 40, 60, 1160, 780, imagecolorallocate($g, 191, 219, 254));

            $tulis = function (string $teks, int $ukuran, int $y, int $warna, string $font) use ($g) {
                $kotak = imagettfbbox($ukuran, 0, $font, $teks);
                imagettftext($g, $ukuran, 0, intdiv(1200 - $kotak[2] + $kotak[0], 2), $y, $warna, $font, $teks);
            };
            $tulis('SERTIFIKAT PELATIHAN', 34, 190, $biru, $tebal);
            $tulis('diberikan kepada', 16, 270, $abu, $biasa);
            $tulis($nama, 38, 360, imagecolorallocate($g, 15, 23, 42), $tebal);
            $tulis('atas penyelesaian pelatihan mandiri', 16, 430, $abu, $biasa);
            foreach (explode("\n", wordwrap(Str::limit($judul, 110), 56, "\n", true)) as $k => $baris) {
                $tulis($baris, 20, 500 + $k * 40, $biru, $tebal);
            }
            $tulis('Micro Skill SIMAGANG', 14, 720, $abu, $biasa);
            imagejpeg($g, $penuh, 88);
        }

        return $path;
    }

    private function tandaTangan(string $path): string
    {
        if ($penuh = $this->siapkan($path)) {
            $g = imagecreatetruecolor(400, 160);
            imagesavealpha($g, true);
            imagefill($g, 0, 0, imagecolorallocatealpha($g, 0, 0, 0, 127));
            imagesetthickness($g, 4);
            $tinta = imagecolorallocate($g, 20, 40, 120);
            for ($x = 30; $x < 370; $x += 4) {
                $y = fn ($x) => (int) (80 + sin($x / 14) * 45 * (1 - $x / 480));
                imageline($g, $x, $y($x), $x + 4, $y($x + 4), $tinta);
            }
            imagepng($g, $penuh);
        }

        return $path;
    }

    /** @param array<int, string> $baris isi di bawah judul */
    private function pdf(string $path, string $judul, array $baris): string
    {
        if ($penuh = $this->siapkan($path)) {
            $aman = fn (string $t) => addcslashes(Str::ascii($t), '()\\');
            $teks = 'BT /F2 16 Tf 60 770 Td (' . $aman($judul) . ') Tj /F1 11 Tf 0 -34 Td'
                . implode('', array_map(fn ($b) => ' (' . $aman($b) . ') Tj 0 -18 Td', $baris)) . ' ET';
            $objek = [
                '<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>',
                '<< /Length ' . strlen($teks) . " >>\nstream\n{$teks}\nendstream", '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
                '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
            ];
            $isi = "%PDF-1.4\n";
            $posisi = [];
            foreach ($objek as $k => $o) {
                $posisi[] = strlen($isi);
                $isi .= ($k + 1) . " 0 obj\n{$o}\nendobj\n";
            }
            $xref = strlen($isi);
            $isi .= "xref\n0 7\n0000000000 65535 f \n" . implode('', array_map(fn ($p) => sprintf("%010d 00000 n \n", $p), $posisi))
                . "trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
            File::put($penuh, $isi);
        }

        return $path;
    }
}
