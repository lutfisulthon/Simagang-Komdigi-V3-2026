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

    public function test_awalnya_hanya_data_bblsdm(): void
    {
        $this->actingAs($this->super)->get('/admin/intern')->assertOk()
            ->assertSee('Data kantor')->assertSee('Ahmad Fauzi')->assertDontSee('Peserta Jakarta')->assertDontSee('Hanya lihat');
        $this->get("/admin/intern/{$this->peserta->id}")->assertNotFound();
    }

    public function test_semua_kantor_menampilkan_semua_data_beserta_nama_kantornya(): void
    {
        $absen = Attendance::create(['intern_id' => $this->peserta->id, 'date' => now()->toDateString(), 'status' => 'sakit', 'note' => 'x']);
        Logbook::create(['intern_id' => $this->peserta->id, 'date' => now()->toDateString(), 'activity' => 'Belajar']);
        $this->pilih(KantorDilihat::SEMUA);

        $this->get('/admin/intern')->assertOk()->assertSee('Ahmad Fauzi')->assertSee('Peserta Jakarta')
            ->assertSee('class="nama-kantor"', false)->assertSee('Hanya lihat');
        $this->get('/admin/hari-libur')->assertOk()->assertSee('milik BBLSDM');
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

    public function test_data_kantor_lain_tidak_bisa_diubah(): void
    {
        foreach ([KantorDilihat::SEMUA, $this->kantor->id] as $pilihan) {
            $this->pilih($pilihan);

            $this->get("/admin/intern/{$this->peserta->id}/edit")->assertRedirect(route('admin.intern.index'))->assertSessionHas('error');
            $this->get('/admin/team/create')->assertRedirect(route('admin.team.index'));
            $this->put("/admin/team/{$this->tim->id}", ['name' => 'Diubah'])->assertRedirect(route('admin.team.index'))->assertSessionHas('error');
            $this->post('/admin/team', ['name' => 'Tim Baru'])->assertRedirect(route('admin.team.index'));
            $this->delete("/admin/intern/{$this->peserta->id}")->assertRedirect(route('admin.intern.index'));
            $this->deleteJson("/admin/mentor/{$this->mentor->id}")->assertForbidden();
        }

        $this->assertSame('Tim Aplikasi', $this->tim->fresh()->name);
        $this->assertFalse(Team::where('name', 'Tim Baru')->exists());
        $this->assertNotNull($this->peserta->fresh());
        $this->assertNotNull($this->mentor->fresh());

        // Formulir lama milik kantor lain yang dikirim setelah kembali ke BBLSDM tetap ditolak.
        $this->pilih(Tenant::pusat()->id);
        $this->put("/admin/team/{$this->tim->id}", ['name' => 'Diubah'])->assertNotFound();
        $this->put("/admin/team/{$this->gta->id}", ['name' => 'TIM GTA 2'])->assertSessionHasNoErrors();
        $this->assertSame('TIM GTA 2', $this->gta->fresh()->name);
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

        $this->get("/admin/verifikasi-lowongan/{$lowongan->id}")->assertOk()->assertDontSee('id="kantor-dilihat"', false);
        $this->patch("/admin/verifikasi-lowongan/{$lowongan->id}/approve")->assertRedirect();
        $this->assertSame('disetujui', $lowongan->fresh()->status_verifikasi);
    }

    public function test_admin_lain_tidak_bisa_memilih_kantor(): void
    {
        $this->actingAs($this->admin)->post('/admin/kantor-dilihat', ['kantor' => KantorDilihat::SEMUA])->assertForbidden();
        $this->admin->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('manage_interns', 'web'));
        $this->withSession([KantorDilihat::SESI => KantorDilihat::SEMUA])->get('/admin/intern')->assertOk()
            ->assertDontSee('Peserta Jakarta')->assertDontSee('id="kantor-dilihat"', false);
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
