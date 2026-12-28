<?php

namespace Tests\Feature;

use App\Models\Industri;
use App\Models\Institusi;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\PengajuanReviewedNotification;
use App\Services\PengajuanWhatsappService;
use App\Services\SuratBalasanPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\WorkspaceScenario;
use Tests\TestCase;

/** Surat balasan pengajuan magang memakai kop dan penanda tangan kantor masing-masing. */
class SuratBalasanKantorTest extends TestCase
{
    use RefreshDatabase, WorkspaceScenario;

    private User $pengelola;
    private Industri $industri;
    private Tenant $kantor;
    private User $kampus;
    private Institusi $institusi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpScenario();
        Storage::fake('local');
        [$this->pengelola, $this->industri, $this->kantor] = $this->makeKantor('Kantor Jakarta', 'Asia/Jakarta');
        $this->kampus = $this->makeUser('institusi', 'Kampus Uji');
        $this->institusi = Institusi::create([
            'user_id' => $this->kampus->id, 'nama_institusi' => 'Kampus Uji', 'jenis_institusi' => 'kampus', 'no_hp' => '0812345678', 'is_active' => true,
        ]);
        $this->institusi->forceFill(['status' => 'disetujui'])->save();
    }

    private function pengajuan(string $status = 'pending', int $peserta = 1): Pengajuan
    {
        $lowongan = Lowongan::create([
            'industri_id' => $this->industri->id, 'judul_lowongan' => 'Magang Web', 'posisi_magang' => 'Frontend', 'divisi' => 'IT',
            'deskripsi_pekerjaan' => 'x', 'requirements' => 'x', 'fasilitas' => 'x', 'kuota_peserta' => 50, 'status' => 'dibuka', 'status_verifikasi' => 'disetujui',
        ]);
        $p = Pengajuan::create([
            'institusi_id' => $this->institusi->id, 'lowongan_id' => $lowongan->id, 'surat_path' => 'uji.pdf', 'status' => $status, 'no_surat' => '7/UJI/2026',
            'tujuan_surat' => 'Pimpinan', 'start_date' => '2027-01-04', 'end_date' => '2027-03-21',
        ]);
        for ($i = 1; $i <= $peserta; $i++) {
            $p->details()->create(['nama' => "Peserta <{$i}>", 'email' => "p{$i}@test.local", 'jurusan' => 'TI', 'jenis_kelamin' => 'L', 'no_telp' => '0812']);
        }

        return $p;
    }

    private function atur(): void
    {
        $this->actingAs($this->pengelola)->put('/industri/surat-balasan', [
            'nama_ttd' => 'Dr. Uji & Rekan', 'jabatan_ttd' => 'Kepala Kantor', 'ttd' => UploadedFile::fake()->image('ttd.png', 120, 50),
        ])->assertSessionHasNoErrors();
        $this->kantor->refresh();
    }

    private function adaKalimatSurat(Pengajuan $p): bool
    {
        return str_contains(implode("\n", (new PengajuanReviewedNotification($p->fresh()))->toMail($this->kampus)->introLines), 'Surat balasan');
    }

    public function test_kantor_mengatur_penanda_tangan_sendiri(): void
    {
        $this->actingAs($this->pengelola)->get('/industri/surat-balasan')->assertOk()->assertSee('Jl. Uji No. 1');
        $this->put('/industri/surat-balasan', ['nama_ttd' => 'A', 'jabatan_ttd' => 'B'])->assertSessionHasErrors('ttd');
        $this->get('/industri/surat-balasan/pratinjau')->assertRedirect('/industri/surat-balasan');

        $this->atur();
        $this->assertTrue($this->kantor->suratBalasanSiap());
        $this->assertStringStartsWith("private/surat-balasan/{$this->kantor->id}/", $this->kantor->surat_ttd);
        $this->assertStringStartsWith('%PDF', $this->get('/industri/surat-balasan/pratinjau')->assertOk()->getContent());

        // Tanda tangan lama dihapus saat diganti, dan tidak wajib diunggah ulang.
        $lama = $this->kantor->surat_ttd;
        $this->put('/industri/surat-balasan', ['nama_ttd' => 'Baru', 'jabatan_ttd' => 'B'])->assertSessionHasNoErrors();
        Storage::disk('local')->assertExists($lama);
        $this->atur();
        Storage::disk('local')->assertMissing($lama);

        [$lain] = $this->makeKantor('Kantor Lain');
        $this->actingAs($lain)->get('/industri/surat-balasan')->assertOk()->assertDontSee('Dr. Uji');
        $this->actingAs($this->kampus)->get('/industri/surat-balasan')->assertStatus(403);
    }

    public function test_surat_terbit_setelah_disetujui_dan_bernomor(): void
    {
        $this->atur();
        $p = $this->pengajuan(peserta: 40);
        $url = "/institusi/surat-balasan/{$p->id}";

        $this->actingAs($this->kampus)->get($url)->assertNotFound();
        $this->actingAs($this->pengelola)->putJson("/industri/pengajuan/{$p->id}/update-status", ['status' => 'approved'])
            ->assertUnprocessable()->assertJsonValidationErrors('nomor_surat_balasan');
        $this->putJson("/industri/pengajuan/{$p->id}/update-status", ['status' => 'approved', 'nomor_surat_balasan' => '001/KJ/2026'])->assertOk();

        $this->get("/industri/pengajuan/{$p->id}")->assertOk()->assertSee('Download Surat Balasan')
            ->assertSee('Kirim Notifikasi WhatsApp')->assertSee('https://wa.me/62812345678?text=', false);
        $pesan = app(PengajuanWhatsappService::class)->buildMessage($p->fresh());
        $this->assertStringContainsString('kepada Kantor Jakarta melalui', $pesan);
        $this->assertStringContainsString('mengunduh surat balasan', $pesan);
        $this->assertStringStartsWith('%PDF', $this->get("/industri/pengajuan/surat-balasan/{$p->id}")->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent());
        $this->actingAs($this->kampus)->get("/institusi/pengajuan/{$p->id}")->assertOk()->assertSee('Download Surat Balasan');
        $this->get($url)->assertOk();
        $this->assertTrue($this->adaKalimatSurat($p));
    }

    public function test_tanpa_pengaturan_surat_bblsdm_tidak_pernah_dipakai(): void
    {
        $p = $this->pengajuan();
        $this->actingAs($this->pengelola)->putJson("/industri/pengajuan/{$p->id}/update-status", ['status' => 'approved'])->assertOk();

        $this->get("/industri/pengajuan/surat-balasan/{$p->id}")->assertNotFound();
        $this->get("/industri/pengajuan/{$p->id}")->assertOk()->assertSee('Atur penanda tangan surat')->assertDontSee('Download Surat Balasan');
        $this->actingAs($this->kampus)->get("/institusi/surat-balasan/{$p->id}")->assertNotFound();
        $this->get("/institusi/pengajuan/{$p->id}")->assertOk()->assertSee('Surat balasan belum tersedia')->assertDontSee('Download Surat Balasan');
        $this->assertFalse($this->adaKalimatSurat($p));
        $this->assertStringNotContainsString('surat balasan', app(PengajuanWhatsappService::class)->buildMessage($p->fresh()));

        // Setelah diatur, nomornya bisa disusulkan tanpa mengubah tanggal surat.
        $this->atur();
        Pengajuan::whereKey($p->id)->toBase()->update(['updated_at' => '2026-12-01 09:00:00']);
        $this->get("/industri/pengajuan/{$p->id}")->assertOk()->assertSee('Simpan Nomor');
        [$lain] = $this->makeKantor('Kantor Lain');
        $this->actingAs($lain)->put("/industri/pengajuan/{$p->id}/nomor-surat", ['nomor_surat_balasan' => 'X'])->assertNotFound();
        $this->actingAs($this->pengelola)->put("/industri/pengajuan/{$p->id}/nomor-surat", ['nomor_surat_balasan' => '002/KJ/2026'])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-01', $p->fresh()->updated_at->toDateString());
        $this->actingAs($this->kampus)->get("/institusi/surat-balasan/{$p->id}")->assertOk();
    }

    public function test_surat_bblsdm_tetap_tersedia(): void
    {
        $p = $this->pengajuan('approved');
        $p->forceFill(['tenant_id' => Tenant::pusat()->id])->save();

        $this->assertTrue($p->fresh()->suratBalasanTersedia());
        $this->assertStringContainsString('kepada BBPSDM Komdigi Makassar melalui', app(PengajuanWhatsappService::class)->buildMessage($p->fresh()));
        $this->assertTrue($this->adaKalimatSurat($p));
        if (is_file(storage_path('app/public/balasan_surat/template_balasanSurat.pdf'))) {
            $this->assertStringStartsWith('%PDF', app(SuratBalasanPdfService::class)->render($p->fresh()));
        }
    }
}
