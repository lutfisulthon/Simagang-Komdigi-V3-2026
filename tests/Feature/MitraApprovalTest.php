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
        $this->actingAs($this->admin)->post("/admin/verifikasi-mitra/{$key}/setujui")->assertSessionHas('success');
        Notification::assertSentTo($user, MitraApprovedNotification::class);

        // Sudah diputuskan: tidak bisa diputuskan lagi.
        $this->actingAs($this->admin)->post("/admin/verifikasi-mitra/{$key}/tolak", ['alasan' => 'Berubah pikiran sekali.'])->assertSessionHas('error');

        $this->assertSame('disetujui', $industri->fresh()->status);
        $this->assertSame($this->admin->id, $industri->fresh()->reviewed_by);
        $this->assertSame(['diajukan', 'ditolak', 'diajukan_ulang', 'disetujui'], $industri->riwayatVerifikasi()->pluck('event')->all());
        $this->actingAs($user)->get('/industri/lowongan')->assertOk();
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
        $this->actingAs($this->admin)->get("/admin/verifikasi-mitra/industri-{$draf->id}")->assertNotFound();
        $this->actingAs($this->admin)->get('/admin/verifikasi-mitra?status=semua&jenis=industri')->assertOk()->assertDontSee('Kampus Uji');
        $this->actingAs($this->admin)->get("/admin/verifikasi-mitra/institusi-{$kampus->id}")->assertOk();

        $this->actingAs($this->admin)->post("/admin/verifikasi-mitra/institusi-{$kampus->id}/setujui")->assertSessionHas('success');
        $this->actingAs($user)->get(route('institusi.pengajuan.index'))->assertOk();
    }

    public function test_hanya_admin_yang_bisa_memutuskan(): void
    {
        [$user, $industri] = $this->makeKantor('Kantor Nakal', status: 'pending');

        $this->actingAs($user)->post("/admin/verifikasi-mitra/industri-{$industri->id}/setujui");
        $this->assertSame('pending', $industri->fresh()->status);
    }

    public function test_menyimpan_profil_tidak_mengubah_status(): void
    {
        [$user, $kampus] = $this->kampus('ditolak');

        $this->actingAs($user)->put('/institusi/profile', [
            'name' => 'Admin', 'email' => $user->email, 'nama_institusi' => 'Kampus Baru', 'status' => 'disetujui',
        ])->assertSessionHasNoErrors();

        $this->assertSame('ditolak', $kampus->fresh()->status);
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

        $this->actingAs($this->admin)->post("/admin/verifikasi-mitra/industri-{$industri->id}/setujui");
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
