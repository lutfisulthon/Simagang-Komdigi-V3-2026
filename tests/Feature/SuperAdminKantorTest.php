<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Intern;
use App\Models\Logbook;
use App\Models\Mentor;
use App\Models\Team;
use App\Models\Tenant;
use App\Models\User;
use App\Support\KantorDilihat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\WorkspaceScenario;
use Tests\TestCase;

/** Super admin melihat data semua kantor di halaman operasional, tetapi hanya mengubah data BBLSDM. */
class SuperAdminKantorTest extends TestCase
{
    use RefreshDatabase, WorkspaceScenario;

    private User $super;
    private Tenant $kantor;
    private Team $tim;
    private Mentor $mentor;
    private Intern $peserta;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*' => Http::response([])]);
        $this->setUpScenario();

        $this->super = $this->makeAdmin('Super Uji', 'super_admin');
        [, , $this->kantor] = $this->makeKantor('Kantor Jakarta', 'Asia/Jakarta');
        $this->kantorUji = $this->kantor;
        $this->tim = $this->makeTeam('Tim Aplikasi');
        $this->mentor = $this->makeMentor('Mentor Jakarta', $this->tim);
        $this->peserta = $this->makeIntern('Peserta Jakarta', $this->mentor, $this->tim);
        $this->kantorUji = null;
    }

    private function pilih(int|string $kantor): void
    {
        $this->actingAs($this->super)->from('/admin/intern')->post('/admin/kantor-dilihat', ['kantor' => $kantor])
            ->assertRedirect(route('admin.intern.index'));
    }

    public function test_awalnya_menampilkan_semua_kantor(): void
    {
        $this->actingAs($this->super)->get('/admin/intern')->assertOk()->assertSee('Ahmad Fauzi')->assertSee('Peserta Jakarta');
    }

    public function test_dashboard_nasional_merekap_semua_kantor(): void
    {
        $kampus = $this->makeUser('institusi', 'Kampus Uji');
        \App\Models\Institusi::create(['user_id' => $kampus->id, 'nama_institusi' => 'Kampus Uji', 'jenis_institusi' => 'kampus',
            'nomor_identitas' => '091001', 'no_hp' => '0812345678', 'is_active' => true])
            ->forceFill(['status' => 'disetujui'])->save();
        $this->makeKantor('Kantor Menunggu', status: 'pending');
        $this->peserta->update(['mentor_id' => null]);

        $r = $this->actingAs($this->super)->get('/admin/dashboard')->assertOk()->assertSee('Rekap Nasional')->assertSee('Kantor Jakarta');
        $rekap = $r->viewData('rekapNasional');
        $this->assertSame(
            ['industri' => 1, 'industri_menunggu' => 1, 'institusi' => 1, 'kampus' => 1, 'mentor' => 4, 'aktif' => 4, 'tanpa_mentor' => 1, 'kantor' => 2],
            \Illuminate\Support\Arr::only($rekap['total'], ['industri', 'industri_menunggu', 'institusi', 'kampus', 'mentor', 'aktif', 'tanpa_mentor', 'kantor'])
        );
        $jakarta = $rekap['kantor']->firstWhere('id', $this->kantor->id);
        $this->assertSame([1, 1, 1], [$jakarta->aktif, $jakarta->mentor, $jakarta->tanpa_mentor]);

        // Memilih satu kantor, atau login sebagai admin biasa: dashboard kantor, bukan nasional.
        $this->from('/admin/dashboard')->post('/admin/kantor-dilihat', ['kantor' => $this->kantor->id])->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/dashboard')->assertOk()->assertDontSee('Rekap Nasional');
        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->assertDontSee('Rekap Nasional');
    }

    public function test_memilih_bblsdm_hanya_menampilkan_bblsdm(): void
    {
        $this->pilih(Tenant::pusat()->id);
        $this->get('/admin/intern')->assertOk()
            ->assertSee('Tampilkan data kantor')->assertSee('Ahmad Fauzi')->assertDontSee('Peserta Jakarta')->assertDontSee('data-kantor-lain', false);
        $this->get("/admin/intern/{$this->peserta->id}")->assertNotFound();
    }

    public function test_semua_kantor_menampilkan_semua_data_beserta_nama_kantornya(): void
    {
        $absen = Attendance::create(['intern_id' => $this->peserta->id, 'date' => now()->toDateString(), 'status' => 'sakit', 'note' => 'x']);
        Logbook::create(['intern_id' => $this->peserta->id, 'date' => now()->toDateString(), 'activity' => 'Belajar']);
        $this->pilih(KantorDilihat::SEMUA);

        $this->get('/admin/intern')->assertOk()->assertSee('Ahmad Fauzi')->assertSee('Peserta Jakarta')
            ->assertSee('class="nama-kantor"', false);
        $this->get('/admin/mentor')->assertOk()->assertSee('Rudy Hermayadi')->assertSee('Mentor Jakarta');
        $this->get('/admin/team')->assertOk()->assertSee('TIM GTA')->assertSee('Tim Aplikasi');
        foreach (['/admin/attendance', '/admin/logbook', '/admin/monitoring', "/admin/intern/{$this->peserta->id}", "/admin/attendance/{$absen->id}"] as $url) {
            $this->get($url)->assertOk()->assertSee('Peserta Jakarta');
        }
    }

    public function test_satu_kantor_hanya_menampilkan_data_kantor_itu(): void
    {
        $this->pilih($this->kantor->id);

        $this->get('/admin/intern')->assertOk()->assertSee('Peserta Jakarta')->assertDontSee('Ahmad Fauzi');
        $this->get("/admin/intern/{$this->peserta->id}")->assertOk();
        $this->get("/admin/intern/{$this->ahmad->id}")->assertNotFound();

        $this->pilih(Tenant::pusat()->id);
        $this->get('/admin/intern')->assertSee('Ahmad Fauzi')->assertDontSee('Peserta Jakarta');
    }

    public function test_semua_kantor_super_admin_mengubah_data_kantor_mana_pun(): void
    {
        $this->pilih(KantorDilihat::SEMUA);

        foreach ([$this->gta, $this->tim] as $tim) {
            $this->get("/admin/team/{$tim->id}/edit")->assertOk();
            $this->put("/admin/team/{$tim->id}", ['name' => "Tim Baru {$tim->id}"])->assertSessionHasNoErrors();
            $this->assertSame("Tim Baru {$tim->id}", $tim->fresh()->name);
        }
        $this->assertSame($this->kantor->id, $this->tim->fresh()->tenant_id);
        $this->get("/admin/intern/{$this->peserta->id}/edit")->assertOk();
        $this->delete("/admin/intern/{$this->peserta->id}")->assertSessionMissing('error');
        $this->assertNull($this->peserta->fresh());
    }

    public function test_semua_kantor_data_baru_masuk_ke_kantor_yang_dipilih_di_formulir(): void
    {
        $this->pilih(KantorDilihat::SEMUA);

        $this->get('/admin/team/create')->assertOk()->assertSee('name="kantor_tujuan"', false);
        $this->post('/admin/team', ['name' => 'Tim Pusat'])->assertSessionHasNoErrors();
        $this->post('/admin/team', ['name' => 'Tim Cabang', 'kantor_tujuan' => $this->kantor->id])->assertSessionHasNoErrors();
        $this->post('/admin/team', ['name' => 'Tim Asal', 'kantor_tujuan' => 999999])->assertSessionHasNoErrors();
        $kantor = fn (string $nama) => Team::withoutGlobalScopes()->where('name', $nama)->value('tenant_id');
        $this->assertSame(Tenant::pusat()->id, $kantor('Tim Pusat'));
        $this->assertSame($this->kantor->id, $kantor('Tim Cabang'));
        $this->assertSame(Tenant::pusat()->id, $kantor('Tim Asal'));

        // Pilihan tim di formulir mentor mengikuti kantornya.
        $this->get("/admin/mentor/create?kantor_tujuan={$this->kantor->id}")->assertOk()->assertSee('Tim Aplikasi')->assertDontSee('TIM GTA');

        $this->post('/admin/aktivitas', ['title' => 'Kabar Jakarta', 'type' => 'artikel', 'author_name' => 'Humas', 'content' => 'Isi', 'kantor_tujuan' => $this->kantor->id])->assertSessionHasNoErrors();
        $this->assertSame($this->kantor->id, \App\Models\ActivityPost::withoutGlobalScopes()->where('title', 'Kabar Jakarta')->value('tenant_id'));

        // Hari libur: kalender dan data barunya milik kantor yang dipilih.
        $tanggal = now()->addYear()->startOfYear()->addMonths(6)->next('Wednesday')->toDateString();
        $this->get("/admin/hari-libur?kantor_tujuan={$this->kantor->id}")->assertOk()->assertSee('Berlaku untuk peserta di ' . $this->kantor->nama_tenant);
        $this->post('/admin/hari-libur', ['tanggal' => $tanggal, 'keterangan' => 'HUT kantor', 'kantor_tujuan' => $this->kantor->id])
            ->assertSessionHasNoErrors()->assertRedirectContains('kantor_tujuan=' . $this->kantor->id);
        $this->assertSame($this->kantor->id, \App\Models\HariLibur::withoutGlobalScopes()->where('keterangan', 'HUT kantor')->value('tenant_id'));
    }

    public function test_satu_kantor_lain_bisa_dikelola_penuh(): void
    {
        $this->pilih($this->kantor->id);

        $this->get("/admin/intern/{$this->peserta->id}/edit")->assertOk();
        $this->get('/admin/team/create')->assertOk()->assertDontSee('name="kantor_tujuan"', false);
        $this->put("/admin/team/{$this->tim->id}", ['name' => 'Diubah'])->assertSessionHasNoErrors();
        $this->assertSame('Diubah', $this->tim->fresh()->name);
        $this->post('/admin/team', ['name' => 'Tim Baru'])->assertSessionHasNoErrors();
        $this->assertSame($this->kantor->id, Team::withoutGlobalScopes()->where('name', 'Tim Baru')->value('tenant_id'));

        // Data di luar kantor yang sedang dipilih tetap tidak tersentuh.
        $this->put("/admin/team/{$this->gta->id}", ['name' => 'Salah kantor'])->assertNotFound();
        $this->assertSame('TIM GTA', $this->gta->fresh()->name);
    }

    public function test_admin_biasa_tetap_hanya_mengelola_bblsdm(): void
    {
        foreach (['manage_teams', 'manage_interns', 'manage_mentors'] as $izin) {
            $this->admin->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($izin, 'web'));
        }
        $this->actingAs($this->admin)->withSession([KantorDilihat::SESI => KantorDilihat::SEMUA]);

        $this->put("/admin/team/{$this->tim->id}", ['name' => 'Diubah', 'kantor_tujuan' => $this->kantor->id])->assertNotFound();
        $this->delete("/admin/intern/{$this->peserta->id}")->assertNotFound();
        $this->delete("/admin/mentor/{$this->mentor->id}")->assertNotFound();
        $this->assertSame('Tim Aplikasi', $this->tim->fresh()->name);
        $this->assertNotNull($this->peserta->fresh());
        $this->assertNotNull($this->mentor->fresh());

        $this->get('/admin/team/create')->assertOk()->assertDontSee('name="kantor_tujuan"', false);
        $this->post('/admin/team', ['name' => 'Tim Titipan', 'kantor_tujuan' => $this->kantor->id])->assertSessionHasNoErrors();
        $this->assertSame(Tenant::pusat()->id, Team::withoutGlobalScopes()->where('name', 'Tim Titipan')->value('tenant_id'));
    }

    public function test_daftar_pengajuan_sepuluh_per_halaman(): void
    {
        $kampus = $this->makeUser('institusi', 'Kampus Uji');
        $institusi = \App\Models\Institusi::create(['user_id' => $kampus->id, 'nama_institusi' => 'Kampus Uji', 'jenis_institusi' => 'kampus',
            'nomor_identitas' => '091001', 'no_hp' => '0812345678', 'is_active' => true]);
        $institusi->forceFill(['status' => 'disetujui'])->save();
        $lowongan = \App\Models\Lowongan::create(['industri_id' => $this->kantor->industri_id, 'judul_lowongan' => 'Magang', 'posisi_magang' => 'Web', 'divisi' => 'TI',
            'deskripsi_pekerjaan' => 'x', 'requirements' => 'x', 'fasilitas' => 'x', 'kuota_peserta' => 2, 'status' => 'dibuka', 'status_verifikasi' => 'disetujui']);
        foreach (range(1, 12) as $i) {
            \App\Models\Pengajuan::create(['institusi_id' => $institusi->id, 'lowongan_id' => $lowongan->id, 'surat_path' => 'x.pdf', 'status' => 'pending', 'no_surat' => "{$i}/UJI/2026"]);
        }
        $this->pilih(KantorDilihat::SEMUA);

        foreach ([$this->super->id => '/admin/pengajuan', $this->kantor->industri->user_id => '/industri/pengajuan', $kampus->id => '/institusi/pengajuan'] as $akun => $url) {
            $this->actingAs(User::findOrFail($akun));
            $tabel = $url === '/institusi/pengajuan' ? 'pengajuans' : 'pengajuanTabel';
            $r = $this->get($url)->assertOk()->assertSee('page=2', false);
            $this->assertCount(10, $r->viewData($tabel), $url);
            $this->assertSame(12, $r->viewData('totalPengajuan'), $url);
            $this->assertCount(2, $this->get($url . '?page=2')->assertOk()->viewData($tabel), $url);
        }
    }

    public function test_verifikasi_tetap_berfungsi_saat_melihat_kantor_lain(): void
    {
        $industri = $this->kantor->industri;
        $lowongan = \App\Models\Lowongan::create([
            'industri_id' => $industri->id, 'judul_lowongan' => 'Magang Web', 'posisi_magang' => 'Frontend', 'divisi' => 'Tim Aplikasi',
            'team_id' => $this->tim->id, 'deskripsi_pekerjaan' => 'x', 'requirements' => 'x', 'fasilitas' => 'x',
            'kuota_peserta' => 2, 'status' => 'dibuka', 'status_verifikasi' => 'pending',
        ]);
        $this->pilih($this->kantor->id);

        $this->get("/admin/verifikasi-lowongan/{$lowongan->id}")->assertOk()->assertDontSee('Tampilkan data kantor');
        $this->patch("/admin/verifikasi-lowongan/{$lowongan->id}/approve")->assertRedirect();
        $this->assertSame('disetujui', $lowongan->fresh()->status_verifikasi);
    }

    public function test_chat_publik_mengikuti_kantor_yang_dipilih(): void
    {
        $pesan = fn (User $u, int $kantor, string $teks) => \App\Models\PublicChatMessage::create(['tenant_id' => $kantor, 'user_id' => $u->id, 'text' => $teks]);
        $pusat = Tenant::pusat()->id;
        $pesan($this->ahmad->user, $pusat, 'Halo Makassar');
        $pesan($this->peserta->user, $this->kantor->id, 'Halo Jakarta');
        $teks = fn (string $q) => collect($this->getJson('/public-chat/messages' . $q)->assertOk()->json('messages'));

        // Semua kantor: pesan semua ruang beserta nama kantornya, dan bisa menulis ke ruang BBLSDM.
        $this->actingAs($this->super)->get('/chat-publik')->assertOk()
            ->assertSee('Tampilkan data kantor')->assertSee('kantor=semua', false)->assertSee('Ketik pesan ke ruang BBLSDM');
        $semua = $teks('?kantor=semua');
        $this->assertSame(['Halo Makassar', 'Halo Jakarta'], $semua->pluck('text')->all());
        $this->assertSame('Kantor Jakarta', $semua[1]['kantor']);
        $this->postJson('/public-chat/messages', ['text' => 'Dari super admin'])->assertCreated();
        $this->assertSame($pusat, (int) \App\Models\PublicChatMessage::where('text', 'Dari super admin')->value('tenant_id'));

        // Satu kantor lain: hanya ruang itu, dan tidak menandai ruang sendiri sudah dibaca.
        $this->from('/chat-publik')->post('/admin/kantor-dilihat', ['kantor' => $this->kantor->id])->assertRedirect(route('public-chat.index'));
        $pesan($this->ahmad->user, $pusat, 'Belum dibaca');
        $this->get('/chat-publik')->assertOk()->assertSee('Kantor Jakarta')->assertSee("kirimKe: {$this->kantor->id}", false);
        $r = $this->getJson("/public-chat/messages?viewing=1&kantor={$this->kantor->id}")->assertOk();
        $this->assertSame(['Halo Jakarta'], array_column($r->json('messages'), 'text'));
        $this->assertSame(1, $r->json('unread'));
        $this->assertNotContains('Halo Jakarta', $teks('')->pluck('text')->all());

        // Pesan super admin masuk ke ruang kantor yang dibuka; peran lain tidak bisa memilih ruang.
        $this->travel(1)->minutes();
        $this->postJson('/public-chat/messages?kantor=' . $this->kantor->id, ['text' => 'Untuk Jakarta'])->assertCreated();
        $this->assertSame($this->kantor->id, (int) \App\Models\PublicChatMessage::where('text', 'Untuk Jakarta')->value('tenant_id'));
        $this->actingAs($this->admin)->postJson('/public-chat/messages?kantor=' . $this->kantor->id, ['text' => 'Dari admin'])->assertCreated();
        $this->assertSame($pusat, (int) \App\Models\PublicChatMessage::where('text', 'Dari admin')->value('tenant_id'));
        $this->actingAs($this->super);

        // Moderasi mengikuti pilihan yang sama.
        $this->get('/admin/chat-publik')->assertOk()->assertSee('Tampilkan data kantor')->assertSee('Halo Jakarta')->assertDontSee('Halo Makassar');

        // Selain super admin, ?kantor= diabaikan.
        $this->actingAs($this->admin);
        $this->assertNotContains('Halo Jakarta', $teks('?kantor=semua')->pluck('text')->all());
        $this->actingAs($this->peserta->user);
        $this->assertSame(['Halo Jakarta', 'Untuk Jakarta'], $teks('?kantor=' . $pusat)->pluck('text')->all());
    }

    public function test_workspace_kantor_lain_dikelola_super_admin_kecuali_percakapan_privat(): void
    {
        $buat = fn (int $kantor, string $nama) => tap(new \App\Models\Workspace)->forceFill([
            'tenant_id' => $kantor, 'type' => 'group', 'name' => $nama, 'slug' => \Illuminate\Support\Str::slug($nama),
            'mentor_user_id' => $this->mentor->user_id, 'is_archived' => false,
        ])->save();
        $buat(Tenant::pusat()->id, 'Kelompok Makassar');
        $buat($this->kantor->id, 'Kelompok Jakarta');
        $ws = \App\Models\Workspace::where('name', 'Kelompok Jakarta')->firstOrFail();
        $kanal = fn (string $nama, string $tipe, bool $privat) => \App\Models\Channel::create([
            'workspace_id' => $ws->id, 'name' => $nama, 'type' => $tipe, 'is_private' => $privat, 'created_by' => $this->mentor->user_id]);
        [$umum, $privat, $dm] = [$kanal('umum-uji', 'topic', false), $kanal('rahasia', 'topic', true), $kanal('dm-uji', 'direct', true)];

        $this->actingAs($this->super)->get('/workspace')->assertOk()->assertSee('Tampilkan data kantor')
            ->assertSee('Kelompok Makassar')->assertSee('Kelompok Jakarta')->assertSee('class="nama-kantor', false);
        $this->from('/workspace')->post('/admin/kantor-dilihat', ['kantor' => $this->kantor->id])->assertRedirect(route('workspace.index'));
        $this->get('/workspace')->assertOk()->assertSee('Kelompok Jakarta')->assertDontSee('Kelompok Makassar');
        $this->get("/workspace/{$ws->id}")->assertOk();

        $boleh = fn (string $izin, $data) => $this->super->can($izin, $data);
        $this->assertTrue($boleh('view', $umum));
        $this->assertFalse($boleh('view', $privat));
        $this->assertFalse($boleh('view', $dm));
        foreach (['post', 'react', 'moderate', 'archive'] as $izin) {
            $this->assertTrue($boleh($izin, $umum), $izin);
            $this->assertFalse($boleh($izin, $privat), $izin);
            $this->assertFalse($boleh($izin, $dm), $izin);
        }
        foreach (['upload', 'manageGroup', 'archive'] as $izin) {
            $this->assertTrue($boleh($izin, $ws), $izin);
        }
        $this->assertFalse($this->admin->can('view', $ws));
        $this->actingAs($this->admin)->get('/workspace')->assertOk()->assertDontSee('Kelompok Jakarta')->assertDontSee('Tampilkan data kantor');
    }

    public function test_menu_pengawasan_mengikuti_kantor_yang_dipilih(): void
    {
        [, , $lain] = $this->makeKantor('Kantor Ambon', 'Asia/Jayapura');
        foreach ([[$this->kantor, 'Jakarta'], [$lain, 'Ambon']] as [$kantor, $nama]) {
            Tenant::runAs($kantor, fn () => \App\Models\ActivityPost::create(['title' => "Artikel {$nama}", 'slug' => "artikel-{$nama}", 'type' => 'artikel', 'content' => 'x', 'is_published' => true]));
            \App\Models\Lowongan::create(['industri_id' => $kantor->industri_id, 'judul_lowongan' => "Magang {$nama}", 'posisi_magang' => 'Web', 'divisi' => 'IT',
                'deskripsi_pekerjaan' => 'x', 'requirements' => 'x', 'fasilitas' => 'x', 'kuota_peserta' => 2, 'status' => 'dibuka', 'status_verifikasi' => 'pending']);
        }
        $halaman = ['/admin/aktivitas' => 'Artikel', '/admin/verifikasi-lowongan' => 'Magang', '/admin/mitra' => 'Kantor', '/admin/monitoring/industri' => 'Kantor'];

        $this->actingAs($this->super);
        foreach ($halaman as $url => $awalan) {
            $this->get($url)->assertOk()->assertSee('Tampilkan data kantor')->assertSee("{$awalan} Jakarta")->assertSee("{$awalan} Ambon");
        }
        foreach ($halaman as $url => $awalan) {
            $this->from($url)->post('/admin/kantor-dilihat', ['kantor' => $lain->id])->assertRedirect(url($url));
            $r = $this->get($url)->assertOk()->assertSee("{$awalan} Ambon");
            // Nama kantor lain tetap ada di pil, jadi yang diperiksa isi halamannya saja.
            $this->assertStringNotContainsString("{$awalan} Jakarta", preg_replace('~<form[^>]*kantor-pil.*?</form>~s', '', $r->getContent()), $url);
        }
    }

    public function test_admin_lain_tidak_bisa_memilih_kantor(): void
    {
        $this->actingAs($this->admin)->post('/admin/kantor-dilihat', ['kantor' => KantorDilihat::SEMUA])->assertForbidden();
        $this->admin->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('manage_interns', 'web'));
        $this->withSession([KantorDilihat::SESI => KantorDilihat::SEMUA])->get('/admin/intern')->assertOk()
            ->assertDontSee('Peserta Jakarta')->assertDontSee('Tampilkan data kantor');
        $this->actingAs($this->super)->post('/admin/kantor-dilihat', ['kantor' => 999999])->assertSessionHasErrors('kantor');
    }

    /** Akun super admin yang tertaut ke data industri BBLSDM dulu selalu hanya melihat pengajuan BBLSDM. */
    public function test_pengajuan_mengikuti_pilihan_kantor(): void
    {
        $pusat = Tenant::pusat();
        [, $industriPusat] = $this->makeKantor('Penyelenggara Pusat');
        Tenant::where('industri_id', $industriPusat->id)->update(['industri_id' => null]);
        $pusat->forceFill(['industri_id' => $industriPusat->id])->save();
        $industriPusat->forceFill(['user_id' => $this->super->id, 'tenant_id' => $pusat->id])->save();
        $kampus = $this->makeUser('institusi', 'Kampus Uji');
        $institusi = \App\Models\Institusi::create(['user_id' => $kampus->id, 'nama_institusi' => 'Kampus Uji', 'jenis_institusi' => 'kampus',
            'nomor_identitas' => '091001', 'no_hp' => '0812345678', 'is_active' => true]);
        foreach (['1/PUSAT/2026' => $industriPusat->id, '2/JAKARTA/2026' => $this->kantor->industri_id] as $surat => $industriId) {
            $lowongan = \App\Models\Lowongan::create(['industri_id' => $industriId, 'judul_lowongan' => 'Magang', 'posisi_magang' => 'Web', 'divisi' => 'TI',
                'deskripsi_pekerjaan' => 'x', 'requirements' => 'x', 'fasilitas' => 'x', 'kuota_peserta' => 2, 'status' => 'dibuka', 'status_verifikasi' => 'disetujui']);
            \App\Models\Pengajuan::create(['institusi_id' => $institusi->id, 'lowongan_id' => $lowongan->id, 'surat_path' => 'x.pdf', 'status' => 'pending', 'no_surat' => $surat]);
        }
        $surat = fn () => $this->get('/admin/pengajuan')->assertOk()->viewData('pengajuanTabel')->pluck('no_surat')->sort()->values()->all();

        $this->pilih(KantorDilihat::SEMUA);
        $this->assertSame(['1/PUSAT/2026', '2/JAKARTA/2026'], $surat());
        $this->pilih($this->kantor->id);
        $this->assertSame(['2/JAKARTA/2026'], $surat());
        $this->pilih($pusat->id);
        $this->assertSame(['1/PUSAT/2026'], $surat());

        // Admin biasa tetap hanya melihat BBLSDM.
        \Spatie\Permission\Models\Permission::findOrCreate('manage_pengajuan', 'web');
        $this->admin->givePermissionTo('manage_pengajuan');
        $this->actingAs($this->admin);
        $this->assertSame(['1/PUSAT/2026'], $surat());
    }

    public function test_semua_halaman_admin_terbuka_untuk_setiap_pilihan(): void
    {
        $rusak = [];

        foreach ([KantorDilihat::SEMUA, $this->kantor->id] as $pilihan) {
            $this->pilih($pilihan);

            foreach (Route::getRoutes() as $route) {
                if (! in_array('GET', $route->methods(), true) || str_contains($route->uri(), '{') || ! str_starts_with($route->uri(), 'admin/')) {
                    continue;
                }

                $buffer = ob_get_level();
                $r = $this->get('/' . $route->uri());
                while (ob_get_level() > $buffer) {
                    ob_end_clean();
                }

                if ($r->getStatusCode() >= 400) {
                    $rusak[] = "{$pilihan} /{$route->uri()} => {$r->getStatusCode()} " . mb_substr((string) $r->exception?->getMessage(), 0, 150);
                }
            }
        }

        $this->assertSame([], $rusak);
    }
}
