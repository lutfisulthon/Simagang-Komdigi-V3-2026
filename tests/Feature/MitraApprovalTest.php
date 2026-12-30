<?php

namespace Tests\Feature;

use App\Models\Institusi;
use App\Models\MitraVerification;
use App\Models\User;
use App\Notifications\MitraApprovedNotification;
use App\Notifications\MitraRejectedNotification;
use App\Notifications\MitraSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\WorkspaceFixtures;
use Tests\TestCase;

/** Akun mitra (industri dan kampus/sekolah) harus disetujui admin sebelum memakai menu utama. */
class MitraApprovalTest extends TestCase
{
    use RefreshDatabase, WorkspaceFixtures;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->makeAdmin();
    }

    /** @return array{User, Institusi} */
    private function kampus(string $status = 'draf', array $isi = []): array
    {
        $user = $this->makeUser('institusi', 'Kampus Uji');
        $institusi = Institusi::create($isi + [
            'user_id' => $user->id, 'nama_institusi' => 'Kampus Uji', 'jenis_institusi' => 'kampus',
            'nomor_identitas' => '091001', 'no_hp' => '0812345678', 'is_active' => true,
        ]);
        $institusi->forceFill(['status' => $status])->save();

        return [$user, $institusi];
    }

    public function test_mitra_belum_disetujui_hanya_bisa_membuka_dashboard_profil_dan_status(): void
    {
        [$industri] = $this->makeKantor('Kantor Draf', status: 'draf');
        [$kampus] = $this->kampus();

        foreach (['/industri/dashboard', '/industri/profile/create', '/mitra/verifikasi'] as $url) {
            $this->actingAs($industri)->get($url)->assertOk();
        }
        foreach (['/institusi/dashboard', '/institusi/profile', '/institusi/profile/edit', '/mitra/verifikasi'] as $url) {
            $this->actingAs($kampus)->get($url)->assertOk();
        }

        foreach (['/industri/lowongan', '/industri/intern', '/industri/aktivitas', '/industri/sertifikat'] as $url) {
            $this->actingAs($industri)->get($url)->assertRedirect(route('mitra.verifikasi.show'))->assertSessionHas('info');
        }
        $this->actingAs($kampus)->get(route('institusi.pengajuan.index'))->assertRedirect(route('mitra.verifikasi.show'));
        $this->actingAs($industri)->postJson('/industri/lowongan', [])->assertForbidden();
    }

    public function test_admin_melihat_data_profil_yang_belum_diisi(): void
    {
        [, $institusi] = $this->kampus('pending', ['no_hp' => '']);
        $this->actingAs($this->admin);

        $this->get('/admin/verifikasi-mitra/institusi-' . $institusi->id)->assertOk()
            ->assertSee('Belum diisi: Nomor telepon')->assertSee('Mitra dikabari lewat lonceng dan email');
        $this->get('/admin/verifikasi-mitra')->assertOk()->assertSee('title="Belum diisi: Nomor telepon"', false);

        $institusi->update(['no_hp' => '0812345678']);
        $this->get('/admin/verifikasi-mitra/institusi-' . $institusi->id)->assertOk()->assertDontSee('Belum diisi: ');
    }

    public function test_alur_ajukan_tolak_perbaiki_ajukan_ulang_lalu_disetujui(): void
    {
        Notification::fake();
        [$user, $industri] = $this->makeKantor('Kantor Baru', status: 'draf');
        $key = 'industri-' . $industri->id;

        $this->actingAs($user)->post('/mitra/verifikasi/ajukan')->assertSessionHasErrors('pernyataan');
        $this->actingAs($user)->post('/mitra/verifikasi/ajukan', ['pernyataan' => '1'])->assertSessionHas('success');
        $this->assertSame('pending', $industri->fresh()->status);
        Notification::assertSentTo($this->admin, MitraSubmittedNotification::class);

        // Pengajuan ganda ditolak.
        $this->actingAs($user)->post('/mitra/verifikasi/ajukan', ['pernyataan' => '1'])->assertSessionHas('error');

        $this->actingAs($this->admin)->get('/admin/verifikasi-mitra')->assertOk()->assertSee('Kantor Baru');
        $this->actingAs($this->admin)->post("/admin/verifikasi-mitra/{$key}/tolak", ['alasan' => 'pendek'])->assertSessionHasErrors('alasan');
        $this->actingAs($this->admin)->post("/admin/verifikasi-mitra/{$key}/tolak", ['alasan' => 'NIB tidak terdaftar di OSS.'])->assertSessionHas('success');
        Notification::assertSentTo($user, MitraRejectedNotification::class);
        $this->actingAs($user)->get('/mitra/verifikasi')->assertOk()->assertSee('NIB tidak terdaftar di OSS.');

        $this->actingAs($user)->post('/mitra/verifikasi/ajukan', ['pernyataan' => '1'])->assertSessionHas('success');
        $this->assertNull($industri->fresh()->rejection_reason);
        $this->actingAs($this->admin)->post("/admin/verifikasi-mitra/{$key}/setujui", ['cek' => ['nib', 'npsn', 'kontak', 'identitas', 'duplikat']])->assertSessionHas('success');
        Notification::assertSentTo($user, MitraApprovedNotification::class);

        // Sudah diputuskan: tidak bisa diputuskan lagi.
        $this->actingAs($this->admin)->post("/admin/verifikasi-mitra/{$key}/tolak", ['alasan' => 'Berubah pikiran sekali.'])->assertSessionHas('error');

        $this->assertSame('disetujui', $industri->fresh()->status);
        $this->assertSame($this->admin->id, $industri->fresh()->reviewed_by);
        $this->assertSame(['diajukan', 'ditolak', 'diajukan_ulang', 'disetujui'], $industri->riwayatVerifikasi()->pluck('event')->all());
        $this->actingAs($user)->get('/industri/lowongan')->assertOk();
    }

    public function test_migrasi_memberi_role_ke_kampus_lama_yang_mendaftar_sendiri(): void
    {
        [$lama] = $this->kampus('disetujui');
        $lama->syncRoles([]);
        $lama->forceFill(['tenant_id' => $this->kantorUji()->id])->save();
        [$admin] = $this->kampus('disetujui');
        $admin->syncRoles(['admin_full']);

        (require database_path('migrations/2026_12_30_000002_assign_role_to_old_institusi_accounts.php'))->up();

        $this->assertSame(['institusi'], User::withoutGlobalScopes()->find($lama->id)->getRoleNames()->all());
        $this->assertNull(User::withoutGlobalScopes()->find($lama->id)->tenant_id);
        $this->assertSame(['admin_full'], User::withoutGlobalScopes()->find($admin->id)->getRoleNames()->all());
    }

    public function test_profil_belum_lengkap_tidak_bisa_diajukan(): void
    {
        [$user, $kampus] = $this->kampus(isi: ['nomor_identitas' => null]);

        $this->actingAs($user)->post('/mitra/verifikasi/ajukan', ['pernyataan' => '1'])->assertSessionHas('error');
        $this->assertSame('draf', $kampus->fresh()->status);
    }

    public function test_instansi_pemerintah_tidak_wajib_mengisi_nib(): void
    {
        [, $industri] = $this->makeKantor('Dinas Uji', status: 'draf');
        $industri->nib = null;
        $this->assertLessThan(100, $industri->profileCompletion()['percent']);

        $industri->jenis_lembaga = 'pemerintah';
        $this->assertSame(100, $industri->profileCompletion()['percent']);
    }

    public function test_kampus_disetujui_dan_mitra_draf_tidak_muncul_di_antrean(): void
    {
        [$user, $kampus] = $this->kampus('pending');
        [, $draf] = $this->makeKantor('Kantor Draf', status: 'draf');

        $this->actingAs($this->admin)->get('/admin/verifikasi-mitra?status=semua')->assertOk()->assertSee('Kampus Uji')->assertDontSee('Kantor Draf');
        $this->actingAs($this->admin)->get("/admin/verifikasi-mitra/industri-{$draf->id}")->assertOk()->assertSee('Belum mengajukan verifikasi');
        $this->actingAs($this->admin)->get('/admin/verifikasi-mitra?status=semua&jenis=industri')->assertOk()->assertDontSee('Kampus Uji');
        $this->actingAs($this->admin)->get("/admin/verifikasi-mitra/institusi-{$kampus->id}")->assertOk();

        $this->actingAs($this->admin)->post("/admin/verifikasi-mitra/institusi-{$kampus->id}/setujui", ['cek' => ['nib', 'npsn', 'kontak', 'identitas', 'duplikat']])->assertSessionHas('success');
        $this->actingAs($user)->get(route('institusi.pengajuan.index'))->assertOk();
    }

    public function test_admin_wajib_mencentang_semua_poin_sebelum_menyetujui(): void
    {
        [, $industri] = $this->makeKantor('Kantor Centang', status: 'pending');
        $url = "/admin/verifikasi-mitra/industri-{$industri->id}";

        $this->actingAs($this->admin)->post("{$url}/setujui", ['cek' => ['nib', 'kontak']])->assertSessionHas('error');
        $this->assertSame('pending', $industri->fresh()->status);

        $this->post("{$url}/setujui", ['cek' => ['nib', 'kontak', 'identitas', 'duplikat']])->assertSessionHas('success');
        $this->assertCount(4, $industri->riwayatVerifikasi()->where('event', 'disetujui')->sole()->checks);
        $this->get($url)->assertOk()->assertSee('Bukan data ganda');
    }

    public function test_dashboard_dan_antrean_menandai_terlambat_dan_belum_mengajukan(): void
    {
        [, $lama] = $this->makeKantor('Kantor Lama Menunggu', status: 'pending');
        $lama->forceFill(['submitted_at' => now()->subDays(4)])->save();
        [, $baru] = $this->makeKantor('Kantor Baru Menunggu', status: 'pending');
        $baru->forceFill(['submitted_at' => now()])->save();
        [, $draf] = $this->makeKantor('Kantor Draf', status: 'draf');

        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()
            ->assertSee('2 pengajuan perlu ditinjau')->assertSee('1 lewat 3 hari')->assertSee('1 akun belum mengajukan')
            ->assertSeeInOrder(['Kantor Baru Menunggu', 'Kantor Lama Menunggu']);
        $this->get('/admin/verifikasi-mitra?status=draf')->assertOk()->assertSee('Kantor Draf')->assertDontSee('Kantor Baru Menunggu');
        $this->get("/admin/verifikasi-mitra/industri-{$lama->id}")->assertSee('Sudah menunggu lebih dari 3 hari');

        // Akun yang belum mengajukan tidak bisa diputuskan.
        $this->post("/admin/verifikasi-mitra/industri-{$draf->id}/setujui", ['cek' => ['nib', 'kontak', 'identitas', 'duplikat']])->assertSessionHas('error');
        $this->assertSame('draf', $draf->fresh()->status);
    }

    public function test_halaman_mitra_publik_hanya_menampilkan_kantor_disetujui_dan_aktif(): void
    {
        [$pengelola, $setuju] = $this->makeKantor('Kantor Tampil');
        [, $lain] = $this->makeKantor('Kantor Tetangga');
        [, $draf] = $this->makeKantor('Kantor Draf', status: 'draf');
        [, $mati] = $this->makeKantor('Kantor Mati');
        foreach ([$lain, $draf, $mati] as $i) {
            \App\Models\Lowongan::forceCreate(['tenant_id' => $i->tenant_id, 'industri_id' => $i->id, 'judul_lowongan' => 'Lowongan ' . $i->nama_industri, 'posisi_magang' => 'Staf',
                'divisi' => 'Umum', 'deskripsi_pekerjaan' => '-', 'requirements' => '-', 'kuota_peserta' => 2, 'durasi_magang' => 3, 'status' => 'dibuka', 'status_verifikasi' => 'disetujui']);
        }
        $mati->forceFill(['is_active' => false])->save();

        // Sama saja untuk tamu maupun pengguna yang login di satu kantor.
        foreach ([null, $pengelola] as $u) {
            if ($u) {
                $this->actingAs($u);
            }
            $this->get('/mitra')->assertOk()->assertSee('Kantor Tampil')->assertSee('Kantor Tetangga')->assertSee('1 lowongan dibuka')
                ->assertDontSee('Kantor Draf')->assertDontSee('Kantor Mati');
            $this->get("/mitra/{$lain->id}")->assertOk()->assertSee('Lowongan Kantor Tetangga');
            $this->get("/mitra/{$draf->id}")->assertNotFound();
            $this->get("/mitra/{$mati->id}")->assertNotFound();
            $this->get('/daftar-lowongan')->assertOk()->assertSee('Lowongan Kantor Tetangga')->assertDontSee('Kantor Mati');
            $this->get('/')->assertOk()->assertSee('Kantor Tetangga')->assertDontSee('Kantor Mati');
        }
    }

    public function test_hanya_admin_yang_bisa_memutuskan(): void
    {
        [$user, $industri] = $this->makeKantor('Kantor Nakal', status: 'pending');

        $this->actingAs($user)->post("/admin/verifikasi-mitra/industri-{$industri->id}/setujui", ['cek' => ['nib', 'npsn', 'kontak', 'identitas', 'duplikat']]);
        $this->assertSame('pending', $industri->fresh()->status);
    }

    public function test_menyimpan_profil_tidak_mengubah_status(): void
    {
        [$user, $kampus] = $this->kampus('ditolak');

        $this->actingAs($user)->put('/institusi/profile', [
            'name' => 'Admin', 'email' => $user->email, 'nama_institusi' => 'Kampus Baru', 'jenis_institusi' => 'sekolah', 'no_hp' => '0811', 'status' => 'disetujui',
        ])->assertRedirect(route('institusi.profile.show'))->assertSessionHasNoErrors();

        $kampus->refresh();
        $this->assertSame(['ditolak', 'Kampus Baru', 'sekolah'], [$kampus->status, $kampus->nama_institusi, $kampus->jenis_institusi]);

        // Jenis hanya sekolah atau kampus; isian lain ditolak dengan pesan, bukan galat 500.
        $this->get(route('institusi.profile.edit'))->assertOk()->assertSee('Kampus / Universitas');
        foreach (['', 'Universitas'] as $salah) {
            $this->put('/institusi/profile', ['name' => 'Admin', 'email' => $user->email, 'nama_institusi' => 'X', 'jenis_institusi' => $salah])
                ->assertSessionHasErrors(['jenis_institusi', 'no_hp']);
            $this->actingAs($this->admin)->put("/admin/mitra/institusi/{$kampus->id}", ['nama' => 'X', 'kategori' => $salah])->assertSessionHasErrors(['kategori', 'kontak']);
            $this->actingAs($user);
        }
        $this->actingAs($this->admin)->put("/admin/mitra/institusi/{$kampus->id}", ['nama' => 'Kampus Admin', 'kategori' => 'kampus', 'kontak' => '0812', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame(['Kampus Admin', 'kampus'], [$kampus->fresh()->nama_institusi, $kampus->fresh()->jenis_institusi]);
    }

    public function test_admin_menambah_institusi_wajib_mengisi_nomor_hp(): void
    {
        $data = ['jenis_mitra' => 'institusi', 'nama_admin' => 'Admin', 'email' => 'baru@test.local', 'password' => 'Rahasia#123',
            'nama_institusi' => 'Kampus Tambahan', 'jenis_institusi' => 'kampus'];

        $this->actingAs($this->admin)->post(route('admin.mitra.store'), $data)->assertSessionHasErrors('no_hp');
        $this->post(route('admin.mitra.store'), $data + ['no_hp' => '0811'])->assertSessionHasNoErrors()->assertRedirect(route('admin.mitra.index'));
        $this->assertSame('disetujui', Institusi::where('nama_institusi', 'Kampus Tambahan')->value('status'));
    }

    public function test_pendaftaran_mandiri_mulai_dari_draf_dan_mitra_buatan_admin_langsung_disetujui(): void
    {
        $this->post('/institusi', [
            'nama_admin' => 'Admin', 'email' => 'mandiri@test.local', 'password' => 'rahasia123',
            'nama_institusi' => 'Kampus Mandiri', 'jenis_institusi' => 'kampus', 'no_hp' => '0812345678',
        ])->assertRedirect(route('login'));
        $this->assertSame('draf', Institusi::where('nama_institusi', 'Kampus Mandiri')->value('status'));

        $kampus = Institusi::create(['user_id' => $this->makeUser('institusi', 'B')->id, 'nama_institusi' => 'B', 'no_hp' => '08']);
        app(\App\Services\MitraVerifikasiService::class)->setujuiLangsung($kampus, $this->admin);
        $this->assertSame('disetujui', $kampus->fresh()->status);
    }

    public function test_akun_mitra_nonaktif_tidak_bisa_masuk(): void
    {
        [$user, $industri] = $this->makeKantor('Kantor Mati');
        $industri->update(['is_active' => false]);

        $this->actingAs($user)->get('/industri/dashboard')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_notifikasi_mitra_punya_judul_dan_tautan(): void
    {
        [$user, $industri] = $this->makeKantor('Kantor Lonceng', status: 'draf');
        $this->actingAs($user)->post('/mitra/verifikasi/ajukan', ['pernyataan' => '1']);

        $n = $this->actingAs($this->admin)->getJson('/notifications')->assertOk()->json('data.0');
        $this->assertSame('mitra_submitted', $n['type']);
        $this->assertSame('Kantor Lonceng', $n['title']);
        $this->assertStringEndsWith("/admin/verifikasi-mitra/industri-{$industri->id}", $n['url']);

        $this->actingAs($this->admin)->post("/admin/verifikasi-mitra/industri-{$industri->id}/setujui", ['cek' => ['nib', 'npsn', 'kontak', 'identitas', 'duplikat']]);
        $n = $this->actingAs($user)->getJson('/notifications')->assertOk()->json('data.0');
        $this->assertSame('mitra_approved', $n['type']);
        $this->assertStringEndsWith('/mitra/verifikasi', $n['url']);
    }

    public function test_riwayat_ikut_terhapus_bersama_mitranya(): void
    {
        [, $kampus] = $this->kampus('pending');
        app(\App\Services\MitraVerifikasiService::class)->setujui($kampus, $this->admin);
        $this->assertSame(1, MitraVerification::count());

        $kampus->delete();
        $this->assertSame(0, MitraVerification::count());
    }
}
