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
            ->assertSee('class="nama-kantor"', false)->assertSee('data-kantor-lain="baris"', false);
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

    public function test_semua_kantor_data_bblsdm_bisa_diubah_data_kantor_lain_tidak(): void
    {
        $this->pilih(KantorDilihat::SEMUA);

        $this->get('/admin/team/create')->assertOk();
        $this->get("/admin/team/{$this->gta->id}/edit")->assertOk();
        $this->put("/admin/team/{$this->gta->id}", ['name' => 'TIM GTA 2'])->assertSessionHasNoErrors();
        $this->assertSame('TIM GTA 2', $this->gta->fresh()->name);
        $this->post('/admin/team', ['name' => 'Tim Baru'])->assertSessionHasNoErrors();
        $this->assertSame(Tenant::pusat()->id, Team::where('name', 'Tim Baru')->value('tenant_id'));

        $this->get("/admin/intern/{$this->peserta->id}/edit")->assertNotFound();
        $this->put("/admin/team/{$this->tim->id}", ['name' => 'Diubah'])->assertNotFound();
        $this->delete("/admin/intern/{$this->peserta->id}")->assertNotFound();
        $this->delete("/admin/mentor/{$this->mentor->id}")->assertNotFound();
        $this->pastikanTidakBerubah();

        $this->get("/admin/intern/{$this->peserta->id}")->assertOk()->assertSee('data-kantor-lain="halaman"', false);
        $this->get("/admin/intern/{$this->ahmad->id}")->assertOk()->assertDontSee('data-kantor-lain', false);
    }

    public function test_satu_kantor_lain_hanya_bisa_dilihat(): void
    {
        $this->pilih($this->kantor->id);

        $this->get('/admin/team')->assertSee('data-hanya-lihat', false);
        $this->get("/admin/intern/{$this->peserta->id}/edit")->assertRedirect(route('admin.intern.index'))->assertSessionHas('error');
        $this->get('/admin/team/create')->assertRedirect(route('admin.team.index'));
        $this->put("/admin/team/{$this->tim->id}", ['name' => 'Diubah'])->assertRedirect(route('admin.team.index'))->assertSessionHas('error');
        $this->post('/admin/team', ['name' => 'Tim Baru'])->assertRedirect(route('admin.team.index'));
        $this->delete("/admin/intern/{$this->peserta->id}")->assertRedirect(route('admin.intern.index'));
        $this->deleteJson("/admin/mentor/{$this->mentor->id}")->assertForbidden();
        $this->assertFalse(Team::where('name', 'Tim Baru')->exists());

        // Formulir lama milik kantor lain yang dikirim setelah kembali ke BBLSDM tetap ditolak.
        $this->pilih(Tenant::pusat()->id);
        $this->put("/admin/team/{$this->tim->id}", ['name' => 'Diubah'])->assertNotFound();
        $this->pastikanTidakBerubah();
    }

    private function pastikanTidakBerubah(): void
    {
        $this->assertSame('Tim Aplikasi', $this->tim->fresh()->name);
        $this->assertNotNull($this->peserta->fresh());
        $this->assertNotNull($this->mentor->fresh());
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
        $this->postJson('/public-chat/messages?kantor=' . $this->kantor->id, ['text' => 'Dari super admin'])->assertCreated();
        $this->assertSame($pusat, (int) \App\Models\PublicChatMessage::where('text', 'Dari super admin')->value('tenant_id'));

        // Satu kantor lain: hanya ruang itu, tanpa kotak tulis, dan tidak menandai ruang sendiri sudah dibaca.
        $this->from('/chat-publik')->post('/admin/kantor-dilihat', ['kantor' => $this->kantor->id])->assertRedirect(route('public-chat.index'));
        $pesan($this->ahmad->user, $pusat, 'Belum dibaca');
        $this->get('/chat-publik')->assertOk()->assertSee('Kantor Jakarta')->assertSee('<footer class="pc-foot" style="display: none"', false);
        $r = $this->getJson("/public-chat/messages?viewing=1&kantor={$this->kantor->id}")->assertOk();
        $this->assertSame(['Halo Jakarta'], array_column($r->json('messages'), 'text'));
        $this->assertSame(1, $r->json('unread'));
        $this->assertNotContains('Halo Jakarta', $teks('')->pluck('text')->all());

        // Moderasi mengikuti pilihan yang sama.
        $this->get('/admin/chat-publik')->assertOk()->assertSee('Tampilkan data kantor')->assertSee('Halo Jakarta')->assertDontSee('Halo Makassar');

        // Selain super admin, ?kantor= diabaikan.
        $this->actingAs($this->admin);
        $this->assertNotContains('Halo Jakarta', $teks('?kantor=semua')->pluck('text')->all());
        $this->actingAs($this->peserta->user);
        $this->assertSame(['Halo Jakarta'], $teks('?kantor=' . $pusat)->pluck('text')->all());
    }

    public function test_workspace_kantor_lain_bisa_dilihat_tetapi_tidak_diubah(): void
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
            $this->assertFalse($boleh($izin, $umum), $izin);
        }
        foreach (['upload', 'manageGroup', 'archive', 'manageSprints'] as $izin) {
            $this->assertFalse($boleh($izin, $ws), $izin);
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
