<?php

namespace Tests\Feature;

use App\Models\ActivityPost;
use App\Models\Attendance;
use App\Models\Institusi;
use App\Models\Pengajuan;
use App\Models\Lowongan;
use App\Models\SharingSession;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\WorkspaceScenario;
use Tests\TestCase;

/** Semua halaman GET tanpa parameter harus terbuka tanpa error server untuk role pemiliknya. */
class SemuaHalamanTest extends TestCase
{
    use RefreshDatabase, WorkspaceScenario;

    /** Bukan halaman biasa: alat pemeliharaan, unduhan berat, atau layanan luar. */
    private const LEWATI = ['convert-font', 'logout'];

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*' => Http::response([])]);
        $this->setUpScenario();
    }

    /** @return array<int, string> halaman yang error, mis. "/admin/x => 500 pesan" */
    private function buka(User $user, array $awalan): array
    {
        $rusak = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if (! in_array('GET', $route->methods(), true) || str_contains($uri, '{') || in_array($uri, self::LEWATI, true)
                || ! in_array(explode('/', $uri)[0], $awalan, true)) {
                continue;
            }

            $buffer = ob_get_level();
            $r = $this->actingAs($user)->get('/' . ltrim($uri, '/'));

            // Halaman ekspor membuka output buffer sendiri.
            while (ob_get_level() > $buffer) {
                ob_end_clean();
            }

            if ($r->getStatusCode() >= 500) {
                $rusak[] = "/{$uri} => {$r->getStatusCode()} " . mb_substr((string) $r->exception?->getMessage(), 0, 200);
            }
        }

        return $rusak;
    }

    private function isiData($intern, ?User $pembuat): void
    {
        Attendance::create(['intern_id' => $intern->id, 'date' => today(), 'status' => 'hadir', 'check_in' => '08:00:00']);
        SharingSession::create(['created_by' => $pembuat->id, 'title' => 'Sesi', 'speaker_user_id' => $intern->user_id, 'session_date' => today(), 'start_time' => '10:00']);
        ActivityPost::create(['created_by' => $pembuat->id, 'title' => 'Artikel', 'type' => 'artikel', 'content' => 'Isi', 'published_at' => now(), 'is_published' => true]);
    }

    public function test_halaman_admin_mentor_dan_intern(): void
    {
        $this->isiData($this->ahmad, $this->admin);
        $super = $this->makeAdmin('Super', 'super_admin');
        $umum = ['workspace', 'notifications', 'public-chat'];

        $this->assertSame([], [
            ...$this->buka($this->admin, ['admin', ...$umum]),
            ...$this->buka($super, ['admin']),
            ...$this->buka($this->rudy->user, ['mentor', ...$umum]),
            ...$this->buka($this->ahmad->user, ['intern', ...$umum]),
        ]);
    }

    public function test_halaman_industri_kampus_dan_publik(): void
    {
        [$industri, $data, $tenant] = $this->makeKantor('Kantor Uji', 'Asia/Jakarta');
        $this->kantorUji = $tenant;
        $tim = $this->makeTeam('Tim Uji');
        $intern = $this->makeIntern('Peserta Uji', $this->makeMentor('Mentor Uji', $tim), $tim);
        $this->kantorUji = null;
        $this->isiData($intern, $industri);

        $kampus = $this->makeUser('institusi', 'Kampus Uji');
        $institusi = Institusi::create(['user_id' => $kampus->id, 'nama_institusi' => 'Kampus Uji', 'no_hp' => '08']);
        $institusi->forceFill(['status' => 'disetujui'])->save();
        $lowongan = Lowongan::create([
            'industri_id' => $data->id, 'judul_lowongan' => 'L', 'posisi_magang' => 'P', 'divisi' => 'D', 'deskripsi_pekerjaan' => 'D',
            'requirements' => 'R', 'fasilitas' => 'F', 'kuota_peserta' => 2, 'status' => 'dibuka', 'status_verifikasi' => 'disetujui',
        ]);
        Pengajuan::create(['institusi_id' => $institusi->id, 'lowongan_id' => $lowongan->id, 'surat_path' => 'x.pdf', 'status' => 'pending']);

        $publik = ['', 'aktivitas', 'daftar-lowongan'];
        $this->assertSame([], [
            ...$this->buka($industri, ['industri', 'mitra', 'notifications', ...$publik]),
            ...$this->buka($kampus, ['institusi', 'mitra', 'notifications', ...$publik]),
            ...$this->buka($intern->user, ['intern', ...$publik]),
        ]);

        // Jam sesi di halaman publik memakai zona kantor penyelenggara.
        $sesi = SharingSession::withoutGlobalScopes()->sole();
        $this->actingAs($this->ahmad->user)->get("/sharing-session/{$sesi->id}")->assertOk()->assertSee('WIB')->assertDontSee('WITA');
        $this->assertSame('Asia/Jakarta', Tenant::find($sesi->tenant_id)->zona_waktu);
    }
}
