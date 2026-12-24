<?php

namespace Tests\Concerns;

use App\Models\Intern;
use App\Models\Mentor;
use App\Models\Team;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Pembuat data uji untuk modul Workspace. Membuat Mentor dan Intern lewat Eloquent,
 * jadi observer provisioning ikut berjalan seperti di aplikasi.
 */
trait WorkspaceFixtures
{
    /** Kantor tempat mentor, peserta, dan tim uji dibuat. Null = BBLSDM. */
    protected ?\App\Models\Tenant $kantorUji = null;

    protected function kantorUji(): \App\Models\Tenant
    {
        return $this->kantorUji ?? \App\Models\Tenant::pusat();
    }

    protected function makeUser(string $role, string $name): User
    {
        // Kolom users.role tidak ada di $fillable, dan akses halaman dicek lewat role Spatie.
        $user = User::forceCreate([
            'name' => $name,
            'email' => Str::slug($name) . '-' . Str::random(6) . '@test.local',
            'password' => Hash::make('password'),
            'role' => $role,
            // Akun kampus dan industri tidak ikut kantor BBLSDM; industri punya tenant sendiri.
            'tenant_id' => in_array($role, ['super_admin', 'institusi', 'industri'], true) ? null : $this->kantorUji()->id,
        ]);

        // Semua role disiapkan: kode aplikasi (mis. pencarian admin penerima notifikasi) gagal bila role belum ada.
        foreach (['super_admin', 'admin_full', 'admin_user_manager', 'admin_data_manager', 'mentor', 'intern', 'institusi', 'industri', $role] as $r) {
            \Spatie\Permission\Models\Role::findOrCreate($r, 'web');
        }

        return $user->assignRole($role);
    }

    protected function makeAdmin(string $name = 'Admin Uji', string $role = 'admin_full'): User
    {
        return $this->makeUser($role, $name);
    }

    /**
     * Kantor industri lengkap dengan tenant dan akun pengelolanya.
     *
     * @return array{User, \App\Models\Industri, \App\Models\Tenant}
     */
    protected function makeKantor(string $nama, string $zona = 'Asia/Makassar', string $status = 'disetujui'): array
    {
        $user = $this->makeUser('industri', $nama);
        $industri = \App\Models\Industri::create([
            'user_id' => $user->id,
            'nama_industri' => $nama,
            'jenis_lembaga' => 'swasta',
            'bidang_industri' => 'Teknologi',
            'logo_industri' => 'logos-industri/uji.png',
            'deskripsi_industri' => 'Kantor uji',
            'alamat_industri' => 'Jl. Uji No. 1',
            'kota_kabupaten' => 'Kota Makassar',
            'email_industri' => Str::slug($nama) . '@industri.test',
            'nomor_telepon_industri' => '0411123456',
            'nib' => '1234567890123',
            'status' => $status,
            'is_active' => true,
        ]);
        $tenant = \App\Models\Tenant::untukIndustri($industri);
        $tenant->update(['zona_waktu' => $zona]);

        return [$user->fresh(), $industri->fresh(), $tenant];
    }

    protected function makeTeam(string $name): Team
    {
        return \App\Models\Tenant::runAs($this->kantorUji(), fn () => Team::create(['name' => $name]));
    }

    protected function makeMentor(string $name, ?Team $team = null): Mentor
    {
        $user = $this->makeUser('mentor', $name);

        return Mentor::create([
            'name' => $name,
            'email' => $user->email,
            'user_id' => $user->id,
            'team_id' => $team?->id,
            'is_active' => true,
        ])->load('user');
    }

    protected function makeIntern(string $name, ?Mentor $mentor = null, ?Team $team = null, array $attributes = []): Intern
    {
        $user = $this->makeUser('intern', $name);

        return Intern::create($attributes + [
            'user_id' => $user->id,
            'name' => $name,
            'gender' => 'Laki-laki',
            'education_level' => 'S1/D4',
            'institution' => 'Universitas Uji',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(2)->toDateString(),
            'is_active' => true,
            'mentor_id' => $mentor?->id,
            'team_id' => $team?->id,
        ])->load('user');
    }

    protected function teamWorkspace(Team $team): Workspace
    {
        return Workspace::where('type', 'team')->where('team_id', $team->id)->firstOrFail();
    }

    protected function internSpace(Intern $intern): Workspace
    {
        return Workspace::where('type', 'intern')->where('intern_id', $intern->id)->firstOrFail();
    }

    /** Anggota aktif (belum left_at) suatu workspace, beserta role-nya: [user_id => role]. */
    protected function activeMembers(Workspace $workspace): array
    {
        return $workspace->members()
            ->wherePivotNull('left_at')
            ->get()
            ->mapWithKeys(fn (User $u) => [$u->id => $u->pivot->role])
            ->all();
    }
}
