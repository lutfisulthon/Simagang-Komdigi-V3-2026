<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Channel;
use App\Models\Industri;
use App\Models\Institusi;
use App\Models\Intern;
use App\Models\Lowongan;
use App\Models\Mentor;
use App\Models\Pengajuan;
use App\Models\PengajuanDetail;
use App\Models\Task;
use App\Models\Team;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\WorkspaceScenario;
use Tests\TestCase;

/** Kantor nonaktif, divisi dari Tim/Bagian, workspace per kantor, dan form admin yang menolak data kantor lain. */
class KantorMandiriTest extends TestCase
{
    use RefreshDatabase, WorkspaceScenario;

    private User $pengelola;
    private Industri $industri;
    private Tenant $kantor;
    private Team $tim;
    private Mentor $mentor;
    private Intern $peserta;
    private Workspace $space;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->setUpScenario();

        [$this->pengelola, $this->industri, $this->kantor] = $this->makeKantor('Kantor Jakarta', 'Asia/Jakarta');
        $this->kantorUji = $this->kantor;
        $this->tim = $this->makeTeam('Tim Aplikasi');
        $this->mentor = $this->makeMentor('Mentor Jakarta', $this->tim);
        $this->peserta = $this->makeIntern('Peserta Jakarta', $this->mentor, $this->tim);
        $this->kantorUji = null;
        $this->space = $this->internSpace($this->peserta);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function nonaktifkan(): void
    {
        $this->industri->update(['is_active' => false]);
    }

    private function isiLowongan(array $ubah = []): array
    {
        return $ubah + [
            'judul_lowongan' => 'Magang Web', 'posisi_magang' => 'Frontend', 'team_id' => $this->tim->id,
            'deskripsi_pekerjaan' => 'x', 'requirements' => 'x', 'fasilitas' => 'x', 'kuota_peserta' => 2, 'status' => 'aktif',
        ];
    }

    private function institusi(User $kampus): Institusi
    {
        $institusi = Institusi::create([
            'user_id' => $kampus->id, 'nama_institusi' => 'Kampus Uji', 'jenis_institusi' => 'kampus',
            'nomor_identitas' => '091001', 'no_hp' => '0812345678', 'is_active' => true,
        ]);
        $institusi->forceFill(['status' => 'disetujui'])->save();

        return $institusi;
    }

    /** Calon peserta yang diajukan kampus ke lowongan Kantor Jakarta. */
    private function calon(): PengajuanDetail
    {
        $institusi = $this->institusi($this->makeUser('institusi', 'Kampus Uji'));
        $pengajuan = Pengajuan::create([
            'institusi_id' => $institusi->id, 'lowongan_id' => $this->buatLowongan()->id, 'surat_path' => 'uji.pdf', 'status' => 'pending',
        ]);

        return PengajuanDetail::create(['pengajuan_id' => $pengajuan->id, 'nama' => 'Calon', 'email' => 'calon@test.local']);
    }

    private function buatLowongan(array $ubah = []): Lowongan
    {
        $isi = $ubah + $this->isiLowongan(['industri_id' => $this->industri->id, 'divisi' => 'Tim Aplikasi', 'status' => 'dibuka', 'status_verifikasi' => 'disetujui']);

        return Lowongan::create($isi);
    }

    public function test_lowongan_yang_belum_disetujui_admin_tidak_bisa_dilamar(): void
    {
        $kampus = $this->makeUser('institusi', 'Kampus Uji');
        $this->institusi($kampus);
        $lowongan = $this->buatLowongan(['status_verifikasi' => 'pending']);
        $isi = fn () => [
            'surat_magang' => UploadedFile::fake()->create('surat.pdf', 5, 'application/pdf'), 'lowongan_id' => $lowongan->id,
            'start_date' => '2026-12-21', 'end_date' => '2027-03-21', 'keperluan' => 'Magang', 'no_surat' => '1/UJI/2026', 'tujuan_surat' => 'Pimpinan',
            'name' => ['Calon'], 'email' => ['calon@test.local'], 'jurusan' => ['Informatika'], 'jenis_kelamin' => ['L'], 'no_telp' => ['0812'], 'izin_data' => '1',
        ];

        $this->actingAs($kampus)->get("/institusi/pengajuan/create/{$lowongan->id}")->assertNotFound();
        $this->post('/institusi/pengajuan', $isi());
        $this->assertSame(0, Pengajuan::where('lowongan_id', $lowongan->id)->count());

        $lowongan->update(['status_verifikasi' => 'disetujui']);
        $this->get("/institusi/pengajuan/create/{$lowongan->id}")->assertOk();
    }

    // ── Divisi dari Tim/Bagian ──

    public function test_divisi_lowongan_dipilih_dari_tim_kantor_sendiri(): void
    {
        $this->actingAs($this->pengelola)->get('/industri/lowongan/create')->assertOk()
            ->assertSee('<select name="team_id"', false)
            ->assertSee('Tim Aplikasi')
            ->assertDontSee('TIM GTA')
            ->assertDontSee('Masukkan nama divisi');

        $this->post('/industri/lowongan', $this->isiLowongan())->assertSessionHasNoErrors()->assertRedirect('/industri/lowongan');
        $lowongan = Lowongan::withoutGlobalScopes()->where('judul_lowongan', 'Magang Web')->sole();
        $this->assertSame($this->tim->id, (int) $lowongan->team_id);
        $this->assertSame('Tim Aplikasi', $lowongan->divisi);

        // Tim kantor lain dan ketikan bebas ditolak.
        $this->post('/industri/lowongan', $this->isiLowongan(['team_id' => $this->gta->id]))->assertSessionHasErrors('team_id');
        $this->post('/industri/lowongan', $this->isiLowongan(['team_id' => null, 'divisi' => 'Bebas']))->assertSessionHasErrors('team_id');
        $this->put("/industri/lowongan/{$lowongan->id}", $this->isiLowongan(['team_id' => $this->gta->id]))->assertSessionHasErrors('team_id');
        $this->assertSame(1, Lowongan::withoutGlobalScopes()->where('judul_lowongan', 'Magang Web')->count());
    }

    public function test_instansi_pemerintah_tanpa_nib_bisa_membuat_lowongan(): void
    {
        $this->industri->update(['nib' => null]);
        $this->actingAs($this->pengelola->fresh())->get('/industri/lowongan/create')->assertRedirect('/industri/lowongan');

        $this->industri->update(['jenis_lembaga' => 'pemerintah']);
        $this->actingAs($this->pengelola->fresh())->get('/industri/lowongan/create')->assertOk();
    }

    public function test_kantor_tanpa_tim_diarahkan_membuat_tim(): void
    {
        [$baru] = $this->makeKantor('Kantor Baru');
        $this->actingAs($baru)->get('/industri/lowongan/create')->assertOk()
            ->assertSee('belum punya Tim/Bagian')
            ->assertSee(route('industri.team.create'));
    }

    public function test_lowongan_lama_dicocokkan_lewat_nama_atau_diminta_pilih_ulang(): void
    {
        $cocok = $this->buatLowongan(['team_id' => null, 'divisi' => 'tim aplikasi']);
        $asing = $this->buatLowongan(['team_id' => null, 'divisi' => 'Divisi Lama']);

        $this->actingAs($this->pengelola)->get("/industri/lowongan/{$cocok->id}/edit")->assertOk()
            ->assertSee('value="' . $this->tim->id . '" selected', false)
            ->assertDontSee('Divisi sebelumnya');
        $this->get("/industri/lowongan/{$asing->id}/edit")->assertOk()->assertSee('Divisi sebelumnya')->assertSee('Divisi Lama');

        $this->put("/industri/lowongan/{$asing->id}", $this->isiLowongan())->assertSessionHasNoErrors();
        $this->assertSame('Tim Aplikasi', $asing->fresh()->divisi);
        $this->assertSame($this->tim->id, (int) $asing->fresh()->team_id);
    }

    public function test_ganti_nama_atau_hapus_tim_ikut_ke_lowongan(): void
    {
        $lowongan = $this->buatLowongan();
        $this->tim->update(['name' => 'Tim Digital']);
        $this->assertSame('Tim Digital', $lowongan->fresh()->divisi);

        $this->tim->delete();
        $this->assertNull($lowongan->fresh()->team_id);
    }

    public function test_edit_lowongan_admin_ikut_memperbarui_tim(): void
    {
        $this->admin->givePermissionTo(Permission::findOrCreate('manage_lowongan', 'web'));
        [, $pusat] = $this->makeKantor('Kantor Balai');
        $pusat->forceFill(['tenant_id' => Tenant::pusat()->id])->saveQuietly();
        Tenant::pusat()->update(['industri_id' => $pusat->id]);
        $lowongan = Tenant::runAs(Tenant::pusat(), fn () => $this->buatLowongan(['industri_id' => $pusat->id, 'team_id' => $this->gta->id, 'divisi' => 'TIM GTA']));

        $this->actingAs($this->admin)->get("/admin/lowongan/{$lowongan->id}/edit")->assertOk()->assertSee('TIM DEA')->assertDontSee('Tim Aplikasi');
        $this->put("/admin/lowongan/{$lowongan->id}", $this->isiLowongan(['team_id' => $this->dea->id]))->assertSessionHasNoErrors();
        $this->assertSame([$this->dea->id, 'TIM DEA'], [(int) $lowongan->fresh()->team_id, $lowongan->fresh()->divisi]);
        $this->put("/admin/lowongan/{$lowongan->id}", $this->isiLowongan())->assertSessionHasErrors('team_id');
    }

    // ── Peserta dengan email akun berbeda dari email pengajuan ──

    public function test_peserta_tetap_terdata_walau_email_akunnya_berbeda_dari_pengajuan(): void
    {
        $calon = $this->calon();
        $kampus = User::where('name', 'Kampus Uji')->sole();
        $this->peserta->forceFill(['pengajuan_detail_id' => $calon->id])->save();
        $this->assertNotSame($calon->email, $this->peserta->user->email);
        $logbook = \App\Models\Logbook::create(['intern_id' => $this->peserta->id, 'date' => now()->toDateString(), 'activity' => 'Belajar']);

        $this->actingAs($this->pengelola)->get('/industri/dashboard')->assertOk()->assertViewHas('interns', fn ($i) => $i->pluck('id')->all() === [$this->peserta->id]);
        $this->assertTrue($this->pengelola->can('view', $logbook));
        foreach (['attendance', 'logbook', 'microskill', 'report'] as $menu) {
            $this->get("/industri/{$menu}")->assertOk();
        }

        $this->actingAs($kampus)->get('/institusi/intern')->assertOk()->assertSee('Peserta Jakarta');
        $this->assertTrue($kampus->can('view', $logbook));

        // Data lama tanpa tautan tetap dicocokkan lewat email.
        $calon->update(['email' => $this->peserta->user->email]);
        $this->peserta->forceFill(['pengajuan_detail_id' => null])->save();
        $this->actingAs($kampus)->get('/institusi/intern')->assertOk()->assertSee('Peserta Jakarta');
    }

    // ── Alumni ──

    public function test_kampus_dan_industri_tetap_bisa_membuka_riwayat_alumni(): void
    {
        $calon = $this->calon();
        $kampus = User::where('name', 'Kampus Uji')->sole();
        $this->peserta->forceFill(['pengajuan_detail_id' => $calon->id, 'is_active' => false])->save();
        $id = $this->peserta->id;
        $hari = now()->toDateString();
        $logbook = \App\Models\Logbook::create(['intern_id' => $id, 'date' => $hari, 'activity' => 'Kegiatan alumni']);
        Attendance::create(['intern_id' => $id, 'date' => $hari, 'status' => 'hadir']);
        \App\Models\FinalReport::create(['intern_id' => $id, 'file_path' => 'uji.pdf', 'file_name' => 'uji.pdf', 'status' => 'pending', 'submitted_at' => now()]);

        $this->actingAs($kampus);
        $this->get('/institusi/intern')->assertOk()->assertSee('Peserta Jakarta');
        $this->get('/institusi/intern?status=alumni')->assertOk()->assertSee('Peserta Jakarta');
        $this->get('/institusi/intern?status=active')->assertOk()->assertDontSee('Peserta Jakarta');

        $sertifikat = \App\Models\Certificate::create(['intern_id' => $id, 'certificate_number' => 'UJI-1', 'issue_date' => $hari]);
        \App\Models\CertificateScore::create(['certificate_id' => $sertifikat->id] + array_fill_keys(['discipline_attendance', 'responsibility', 'teamwork_communication', 'technical_skill', 'work_ethic', 'initiative_creativity', 'micro_skill'], 90));
        $this->get('/institusi/sertifikat')->assertOk()->assertSee('Peserta Jakarta');
        $this->get("/institusi/sertifikat/{$sertifikat->id}")->assertOk();

        // Kampus lain tetap tidak bisa membuka data alumni ini.
        $lain = $this->makeUser('institusi', 'Kampus Lain');
        $this->institusi($lain);
        $this->actingAs($lain)->get("/institusi/sertifikat/{$sertifikat->id}")->assertForbidden();
        $this->get("/institusi/attendance/detail/{$id}")->assertForbidden();
        $this->get('/institusi/intern?status=alumni')->assertOk()->assertDontSee('Peserta Jakarta');

        foreach (['institusi' => $kampus, 'industri' => $this->pengelola] as $role => $akun) {
            $this->actingAs($akun);
            foreach (['attendance', 'logbook', 'microskill'] as $menu) {
                $this->get("/{$role}/{$menu}")->assertOk()->assertSee('Peserta Jakarta (Alumni)');
            }
            $this->get("/{$role}/attendance")->assertViewHas('todayAbsentInterns', fn ($i) => $i->isEmpty());
            $this->get("/{$role}/attendance/detail/{$id}")->assertOk();
            $this->get("/{$role}/logbook/{$logbook->id}")->assertOk();
        }

        $this->get('/industri/report')->assertOk()->assertViewHas('reports', fn ($r) => $r->total() === 1);
        $this->get('/industri/dashboard')->assertOk()
            ->assertViewHas('interns', fn ($i) => $i->isEmpty())
            ->assertViewHas('hadirHariIni', 0)
            ->assertViewHas('laporanPending', 1);
    }

    public function test_peserta_otomatis_menjadi_alumni_setelah_tanggal_selesai(): void
    {
        $this->assertFalse($this->space->fresh()->is_archived);
        $lain = $this->ahmad;
        Intern::query()->update(['end_date' => '2026-12-31']);
        $alumni = fn () => Intern::withoutGlobalScopes()->where('is_active', false)->pluck('id');

        // Hari terakhir masih aktif.
        Carbon::setTestNow(Carbon::parse('2026-12-31 23:00:00', 'Asia/Jakarta'));
        $this->artisan('intern:mark-alumni', ['--zona' => 'Asia/Jakarta'])->assertSuccessful();
        $this->assertCount(0, $alumni());

        // 00:05 WITA = 23:05 WIB: BBLSDM sudah berganti hari, Jakarta belum.
        Carbon::setTestNow(Carbon::parse('2027-01-01 00:05:00', 'Asia/Makassar'));
        $this->artisan('intern:mark-alumni')->assertSuccessful();
        $this->assertTrue($alumni()->contains($lain->id));
        $this->assertFalse($alumni()->contains($this->peserta->id));

        Carbon::setTestNow(Carbon::parse('2027-01-01 00:05:00', 'Asia/Jakarta'));
        $this->artisan('intern:mark-alumni', ['--zona' => 'Asia/Jakarta'])->assertSuccessful();
        $this->assertTrue($alumni()->contains($this->peserta->id));
        $this->assertTrue($this->space->fresh()->is_archived);
        $this->artisan('intern:mark-alumni', ['--zona' => 'Mars/Phobos'])->assertFailed();

        // Diaktifkan lagi hanya bila tanggal selesainya diperpanjang.
        $url = "/industri/monitoring/{$this->peserta->id}/mark-active";
        $this->actingAs($this->pengelola)->post($url)->assertSessionHas('error');
        $this->assertFalse($this->peserta->fresh()->is_active);
        $this->peserta->fresh()->update(['end_date' => '2027-02-28']);
        $this->post($url)->assertSessionHas('success');
        $this->artisan('intern:mark-alumni')->assertSuccessful();
        $this->assertTrue($this->peserta->fresh()->is_active);
    }

    // ── Kantor nonaktif ──

    public function test_sesi_web_dan_login_kantor_nonaktif_ditolak(): void
    {
        $this->actingAs($this->peserta->user)->get('/intern/dashboard')->assertOk();
        $this->nonaktifkan();

        foreach ([$this->peserta->user, $this->mentor->user, $this->pengelola] as $user) {
            $this->actingAs($user)->get('/workspace')->assertRedirect(route('login'))->assertSessionHasErrors('email');
            $this->assertGuest();
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        // Kantor lain tidak terpengaruh, dan kantor yang diaktifkan lagi langsung bisa masuk.
        $this->actingAs($this->ahmad->user)->get('/intern/dashboard')->assertOk();
        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();
        $this->industri->update(['is_active' => true]);
        $this->actingAs($this->peserta->user)->get('/intern/dashboard')->assertOk();
    }

    public function test_token_dan_login_mobile_kantor_nonaktif_ditolak(): void
    {
        $masuk = ['email' => $this->peserta->user->email, 'password' => 'password'];
        $token = $this->postJson('/api/login', $masuk)->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/profile')->assertOk();

        $this->nonaktifkan();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/profile')->assertUnauthorized()->assertSee('dinonaktifkan');
        $this->postJson('/api/login', $masuk)->assertForbidden()->assertSee('dinonaktifkan');
    }

    public function test_alfa_otomatis_melewati_kantor_nonaktif(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 12:05:00', 'Asia/Jakarta'));
        $this->nonaktifkan();
        $this->artisan('attendance:mark-alfa', ['--zona' => 'Asia/Jakarta'])->assertSuccessful();
        $this->assertSame(0, Attendance::where('intern_id', $this->peserta->id)->count());

        $this->industri->update(['is_active' => true]);
        $this->artisan('attendance:mark-alfa', ['--zona' => 'Asia/Jakarta'])->assertSuccessful();
        $this->assertSame(1, Attendance::where('intern_id', $this->peserta->id)->count());
    }

    public function test_lowongan_kantor_nonaktif_tidak_tampil_ke_publik_dan_kampus(): void
    {
        $this->buatLowongan(['judul_lowongan' => 'Lowongan Jakarta']);
        $kampus = $this->makeUser('institusi', 'Kampus Uji');
        $this->institusi($kampus);

        $this->get('/daftar-lowongan')->assertOk()->assertSee('Lowongan Jakarta');
        $this->nonaktifkan();
        $this->get('/daftar-lowongan')->assertOk()->assertDontSee('Lowongan Jakarta');
        $this->actingAs($kampus)->get('/institusi/lowongan')->assertOk()->assertDontSee('Lowongan Jakarta');
    }

    // ── Workspace per kantor ──

    public function test_admin_bblsdm_tidak_bisa_membuka_isi_workspace_kantor_lain(): void
    {
        $tugas = $this->tugasJakarta();
        $kanal = Channel::where('workspace_id', $this->space->id)->firstOrFail();

        $this->actingAs($this->admin)->get("/workspace/{$this->space->id}")->assertForbidden();
        $this->getJson("/workspace/tasks/{$tugas->id}")->assertForbidden();
        $this->postJson("/workspace/tasks/{$tugas->id}/comments", ['body' => 'x'])->assertForbidden();
        $this->getJson("/workspace/channels/{$kanal->id}/messages")->assertForbidden();
        $this->getJson("/workspace/channels?workspace_id={$this->space->id}")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/workspace/interns/{$this->peserta->id}/tasks")->assertForbidden();
        $this->postJson("/workspace/teams/{$this->tim->id}/labels", ['name' => 'x', 'color' => '#000000'])->assertForbidden();
        $this->get('/workspace')->assertOk()->assertDontSee('Peserta Jakarta')->assertDontSee('Tim Aplikasi')->assertSee('Ahmad Fauzi');

        // BBLSDM sendiri tetap terbuka penuh.
        $this->get("/workspace/{$this->wsGta->id}")->assertOk();
        $this->getJson("/workspace/channels/{$this->dmSiti->id}/messages")->assertOk();

        $progres = $this->actingAs($this->admin)->getJson("/workspace/progress?intern_ids[]={$this->peserta->id}&intern_ids[]={$this->ahmad->id}")->assertOk();
        $this->assertSame([$this->ahmad->id], array_keys($progres->json('interns')));
        $this->assertNotContains('Tim Aplikasi', collect($progres->json('teams'))->pluck('team.name')->all());
        $this->assertNotContains($this->tim->id, collect($this->getJson('/workspace/dashboard')->assertOk()->json('data.teams'))->pluck('team_id')->all());
    }

    public function test_super_admin_mengelola_workspace_kantor_lain_kecuali_percakapan_privat(): void
    {
        $tugas = $this->tugasJakarta();
        $dm = Channel::where('workspace_id', $this->space->id)->where('type', 'direct')->firstOrFail();
        $umum = Channel::where('workspace_id', $this->teamWorkspace($this->tim)->id)->where('type', '!=', 'direct')->firstOrFail();
        $pesan = $this->actingAs($this->mentor->user)->postJson("/workspace/channels/{$umum->id}/messages", ['body' => 'Halo tim'])->assertCreated()->json('data.id');

        $this->actingAs($this->makeUser('super_admin', 'Super'))->get('/workspace')->assertOk()->assertSee('Peserta Jakarta')->assertSee('Ahmad Fauzi');
        $this->get("/workspace/{$this->space->id}")->assertOk();
        $this->getJson("/workspace/tasks/{$tugas->id}")->assertOk();
        $this->getJson("/workspace/channels/{$umum->id}/messages")->assertOk();
        $this->getJson("/workspace/interns/{$this->peserta->id}/tasks")->assertOk();
        $progres = $this->getJson("/workspace/progress?intern_ids[]={$this->peserta->id}&intern_ids[]={$this->ahmad->id}")->assertOk();
        $this->assertEqualsCanonicalizing([$this->ahmad->id, $this->peserta->id], array_keys($progres->json('interns')));

        // Percakapan privat tetap tertutup.
        $this->getJson("/workspace/channels/{$dm->id}/messages")->assertForbidden();
        $this->postJson("/workspace/channels/{$dm->id}/messages", ['body' => 'x'])->assertForbidden();

        $this->assertSame(0, collect($this->getJson("/workspace/channels?workspace_id={$umum->workspace_id}")->json('data'))->sum('unread_count'));

        // Selain itu haknya sama seperti di BBLSDM.
        $this->postJson("/workspace/channels/{$umum->id}/messages", ['body' => 'x'])->assertCreated();
        $this->deleteJson("/workspace/messages/{$pesan}")->assertSuccessful();
        $this->postJson("/workspace/tasks/{$tugas->id}/comments", ['body' => 'x'])->assertCreated();
        $this->postJson("/workspace/teams/{$this->tim->id}/labels", ['name' => 'x', 'color' => '#000000'])->assertCreated();

        // BBLSDM sendiri tetap terbuka penuh.
        $this->getJson("/workspace/channels/{$this->dmSiti->id}/messages")->assertOk();
    }

    public function test_admin_bblsdm_melihat_rekap_tugas_kantor_lain(): void
    {
        $this->tugasJakarta();
        $this->admin->givePermissionTo(Permission::findOrCreate('manage_interns', 'web'));
        $this->actingAs($this->admin)->get("/admin/monitoring/industri/{$this->industri->id}")->assertOk()
            ->assertSee('Tugas selesai: 0 dari 1');
    }

    public function test_akun_industri_memantau_workspace_kantornya_tanpa_bisa_mengubah(): void
    {
        $tugas = $this->tugasJakarta();
        $dm = Channel::where('workspace_id', $this->space->id)->where('type', 'direct')->first();
        $umum = Channel::where('workspace_id', $this->teamWorkspace($this->tim)->id)->where('type', '!=', 'direct')->firstOrFail();
        $pesan = $this->actingAs($this->mentor->user)->postJson("/workspace/channels/{$umum->id}/messages", ['body' => 'Halo tim'])->assertCreated()->json('data.id');

        $this->actingAs($this->pengelola)->get('/workspace')->assertOk()->assertSee('Peserta Jakarta')->assertDontSee('Ahmad Fauzi')->assertDontSee('TIM GTA')
            ->assertDontSee('untuk membuat tugas pertama');
        $this->assertSame(0, collect($this->getJson("/workspace/channels?workspace_id={$umum->workspace_id}")->json('data'))->sum('unread_count'));
        $this->get('/industri/dashboard')->assertOk()->assertSee(route('workspace.index'));
        foreach (['board', 'list', 'timeline', 'deadline', 'laporan', 'channel', 'activity'] as $tab) {
            $this->get("/workspace/{$this->space->id}?tab={$tab}")->assertOk();
        }
        $this->getJson("/workspace/tasks/{$tugas->id}")->assertOk()->assertJsonPath('data.can.comment', false)->assertJsonPath('data.can.update', false);
        $this->getJson("/workspace/channels/{$umum->id}/messages")->assertOk()->assertSee('Halo tim');
        $this->getJson("/workspace/interns/{$this->peserta->id}/tasks")->assertOk();
        $this->getJson("/workspace/recap?intern_id={$this->peserta->id}")->assertOk();
        $this->getJson('/workspace/progress')->assertOk()->assertJsonPath('teams.0.team.name', 'Tim Aplikasi')->assertJsonCount(1, 'teams');
        $this->peserta->forceFill(['pengajuan_detail_id' => $this->calon()->id])->save();
        $this->get("/industri/intern/{$this->peserta->id}")->assertOk()->assertSee('Tugas di Workspace');

        // Hanya membaca.
        $this->postJson("/workspace/{$this->space->id}/tasks", ['title' => 'x'])->assertForbidden();
        $this->putJson("/workspace/tasks/{$tugas->id}", ['title' => 'x'])->assertForbidden();
        $this->postJson("/workspace/tasks/{$tugas->id}/comments", ['body' => 'x'])->assertForbidden();
        $this->postJson("/workspace/channels/{$umum->id}/messages", ['body' => 'x'])->assertForbidden();
        $this->postJson("/workspace/messages/{$pesan}/reactions", ['emoji' => '👍'])->assertForbidden();
        $this->deleteJson("/workspace/messages/{$pesan}")->assertForbidden();
        $this->postJson("/workspace/{$umum->workspace_id}/channels", ['name' => 'baru'])->assertForbidden();
        $this->postJson("/workspace/teams/{$this->tim->id}/labels", ['name' => 'x', 'color' => '#000000'])->assertForbidden();
        $this->postJson('/workspace/attachments', ['workspace_id' => $this->space->id, 'file' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')])->assertForbidden();

        // Percakapan privat peserta dan mentor tetap tertutup, begitu juga kantor lain.
        $this->assertNotNull($dm);
        $this->getJson("/workspace/channels/{$dm->id}/messages")->assertForbidden();
        $this->assertNotContains($dm->id, collect($this->getJson("/workspace/channels?workspace_id={$this->space->id}")->json('data'))->pluck('id')->all());
        $this->get("/workspace/{$this->wsGta->id}")->assertForbidden();
    }

    public function test_industri_yang_belum_disetujui_belum_bisa_membuka_workspace(): void
    {
        [$draf] = $this->makeKantor('Kantor Draf', status: 'draf');
        $this->actingAs($draf)->get('/workspace')->assertForbidden();
        $this->get('/industri/dashboard')->assertOk();
    }

    private function tugasJakarta(): Task
    {
        $this->postTask($this->mentor->user, $this->space, ['title' => 'Tugas Jakarta', 'assignee_ids' => [$this->peserta->id]])->assertCreated();

        return Task::where('title', 'Tugas Jakarta')->sole();
    }

    // ── Form admin ──

    public function test_form_admin_menolak_data_kantor_lain(): void
    {
        foreach (['manage_mentors', 'manage_interns', 'manage_certificates'] as $izin) {
            $this->admin->givePermissionTo(Permission::findOrCreate($izin, 'web'));
        }
        $this->actingAs($this->admin);

        $this->post('/admin/mentor', ['name' => 'M', 'team_id' => $this->tim->id])->assertSessionHasErrors('team_id');
        $this->put("/admin/mentor/{$this->rudy->id}", ['name' => 'M', 'team_id' => $this->tim->id])->assertSessionHasErrors('team_id');
        $this->post('/admin/intern', ['mentor_id' => $this->mentor->id])->assertSessionHasErrors('mentor_id');
        $this->put("/admin/intern/{$this->ahmad->id}", ['mentor_id' => $this->mentor->id])->assertSessionHasErrors('mentor_id');
        $this->assertSame($this->gta->id, (int) $this->rudy->fresh()->team_id);
    }

    public function test_admin_tidak_bisa_menerima_calon_peserta_kantor_lain(): void
    {
        $this->admin->givePermissionTo(Permission::findOrCreate('manage_interns', 'web'));
        $calon = $this->calon();

        $this->actingAs($this->admin)->post('/admin/intern', [
            'name' => 'Calon', 'email' => 'calon@test.local', 'gender' => 'Laki-laki', 'education_level' => 'S1/D4', 'institution' => 'Kampus Uji',
            'mentor_id' => $this->rudy->id, 'pengajuan_detail_id' => $calon->id, 'start_date' => '2027-01-04', 'end_date' => '2027-03-04',
            'photo' => UploadedFile::fake()->image('a.jpg'), 'password' => 'Rahasia-123!', 'password_confirmation' => 'Rahasia-123!',
        ])->assertSessionHasErrors('pengajuan_detail_id');
        $this->assertFalse(User::where('email', 'calon@test.local')->exists());
    }
}
