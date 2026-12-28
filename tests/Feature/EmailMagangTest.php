<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\FinalReport;
use App\Models\Industri;
use App\Models\Intern;
use App\Models\Lowongan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MagangNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\WorkspaceScenario;
use Tests\TestCase;

/** Email dan lonceng untuk verifikasi mitra, verifikasi lowongan, laporan akhir, dan sertifikat terbit. */
class EmailMagangTest extends TestCase
{
    use RefreshDatabase, WorkspaceScenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpScenario();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array<int, string> "subjek + isi" email yang diterima user */
    private function email(User $user): array
    {
        return app('mailer')->getSymfonyTransport()->messages()
            ->filter(fn ($m) => collect($m->getEnvelope()->getRecipients())->contains(fn ($r) => $r->getAddress() === $user->email))
            ->map(fn ($m) => $m->getOriginalMessage()->getSubject() . "\n" . $m->getOriginalMessage()->getTextBody())
            ->values()->all();
    }

    private function lonceng(User $user, string $jenis): array
    {
        return collect($this->actingAs($user)->getJson('/notifications')->assertOk()->json('data'))->firstWhere('type', $jenis);
    }

    private function lowongan(Industri $industri): Lowongan
    {
        return Lowongan::create([
            'industri_id' => $industri->id, 'judul_lowongan' => 'Magang Web', 'posisi_magang' => 'Frontend', 'divisi' => 'IT',
            'deskripsi_pekerjaan' => 'x', 'requirements' => 'x', 'fasilitas' => 'x', 'kuota_peserta' => 5, 'status' => 'dibuka', 'status_verifikasi' => 'pending',
        ]);
    }

    private function laporan(Intern $intern): FinalReport
    {
        return FinalReport::create(['intern_id' => $intern->id, 'file_path' => 'final-reports/uji.pdf', 'file_name' => 'uji.pdf', 'status' => 'pending', 'submitted_at' => now()]);
    }

    private function sertifikat(Intern $intern, string $terbit): Certificate
    {
        return Certificate::create(['intern_id' => $intern->id, 'certificate_number' => 'CERT-UJI-' . $intern->id, 'issue_date' => $terbit]);
    }

    private function nilai(string $terbit, array $tambah = []): array
    {
        return $tambah + ['issue_date' => $terbit, 'discipline_attendance' => 90, 'responsibility' => 90, 'teamwork_communication' => 90,
            'technical_skill' => 90, 'work_ethic' => 90, 'initiative_creativity' => 90];
    }

    public function test_pengajuan_verifikasi_mitra_dikirim_ke_admin(): void
    {
        [$user, $industri] = $this->makeKantor('Kantor Baru', status: 'draf');
        $this->actingAs($user)->post('/mitra/verifikasi/ajukan', ['pernyataan' => '1']);

        $email = $this->email($this->admin);
        $this->assertCount(1, $email);
        $this->assertStringStartsWith('Pengajuan verifikasi dari Kantor Baru', $email[0]);
        $this->assertStringContainsString("/admin/verifikasi-mitra/industri-{$industri->id}", $email[0]);
    }

    public function test_hasil_verifikasi_lowongan_dikirim_ke_industri(): void
    {
        [$user, $industri] = $this->makeKantor('Kantor Jakarta');
        $this->admin->givePermissionTo(Permission::findOrCreate('manage_lowongan', 'web'), Permission::findOrCreate('view_verifikasi_lowongan', 'web'));
        $lowongan = $this->lowongan($industri);
        $putuskan = fn (string $aksi) => $this->actingAs($this->admin)->patch("/admin/verifikasi-lowongan/{$lowongan->id}/{$aksi}")->assertRedirect();

        $putuskan('approve');
        $putuskan('approve'); // tanpa perubahan: tidak ada email kedua
        $this->assertCount(1, $this->email($user));
        $this->assertStringStartsWith('Lowongan disetujui: Magang Web', $this->email($user)[0]);

        $putuskan('reject');
        $this->assertStringStartsWith('Lowongan ditolak: Magang Web', $this->email($user)[1]);

        $this->get($this->lonceng($user, 'lowongan_reviewed')['url'])->assertOk();
    }

    public function test_lowongan_bblsdm_tidak_dikabarkan(): void
    {
        [$user, $pusat] = $this->makeKantor('Industri BBLSDM');
        Tenant::pusat()->update(['industri_id' => $pusat->id]);
        $lowongan = $this->lowongan($pusat);
        $lowongan->update(['status_verifikasi' => 'disetujui']);

        app(MagangNotifier::class)->lowonganDiverifikasi($lowongan);
        $this->assertSame([], $this->email($user));
    }

    public function test_hasil_laporan_akhir_dikirim_ke_peserta(): void
    {
        $laporan = $this->laporan($this->ahmad);
        $nilai = fn () => $this->actingAs($this->rudy->user)->put("/mentor/report/{$laporan->id}/grade", ['score' => 90, 'mentor_note' => 'Bagus sekali'])->assertRedirect();

        $nilai();
        $nilai(); // disimpan ulang tanpa perubahan
        $email = $this->email($this->ahmad->user);
        $this->assertCount(1, $email);
        foreach (['Laporan akhir disetujui', 'Nilai: A (90)', 'Catatan: Bagus sekali', '/intern/report'] as $teks) {
            $this->assertStringContainsString($teks, $email[0]);
        }

        $n = $this->lonceng($this->ahmad->user, 'report_reviewed');
        $this->assertSame('Nilai A (90) · Bagus sekali', $n['body']);
        $this->get($n['url'])->assertOk();

        $this->assertSame([], $this->email($this->siti->user));
    }

    public function test_admin_bisa_menyetujui_laporan_setelah_mentor_memberi_nilai(): void
    {
        $this->admin->givePermissionTo(Permission::findOrCreate('manage_reports', 'web'), Permission::findOrCreate('view_reports', 'web'));
        $laporan = $this->laporan($this->ahmad);
        $this->actingAs($this->admin)->get("/admin/report/{$laporan->id}")->assertOk()
            ->assertSee('<option value="" disabled selected>Pilih status</option>', false)->assertDontSee('<option value="pending"', false);
        $setujui = fn () => $this->actingAs($this->admin)->put("/admin/report/{$laporan->id}/status", ['status' => 'approved']);

        $setujui()->assertSessionHas('error');
        $this->assertSame('pending', $laporan->fresh()->status);
        $this->assertSame([], $this->email($this->ahmad->user));

        $laporan->update(['score' => 90, 'grade' => 'A']);
        $setujui()->assertSessionHas('success');
        $this->assertSame('approved', $laporan->fresh()->status);
        $this->assertStringContainsString('Nilai: A (90)', $this->email($this->ahmad->user)[0]);
    }

    public function test_revisi_dan_penolakan_laporan_menyebut_catatannya(): void
    {
        $laporan = $this->laporan($this->ahmad);
        $notifier = app(MagangNotifier::class);

        $laporan->update(['status' => 'pending', 'needs_revision' => true, 'admin_note' => 'Lengkapi lampiran']);
        $notifier->laporanDiperiksa($laporan);
        $laporan->update(['status' => 'rejected', 'needs_revision' => false, 'admin_note' => null]);
        $notifier->laporanDiperiksa($laporan);

        $email = $this->email($this->ahmad->user);
        $this->assertStringStartsWith('Laporan akhir perlu direvisi', $email[0]);
        $this->assertStringContainsString('Catatan: Lengkapi lampiran', $email[0]);
        $this->assertStringStartsWith('Laporan akhir ditolak', $email[1]);
    }

    public function test_sertifikat_terbit_hari_ini_langsung_dikabarkan_sekali(): void
    {
        $this->actingAs($this->rudy->user)->post('/mentor/certificates', $this->nilai(now()->toDateString(), ['intern_id' => $this->ahmad->id]))->assertRedirect();

        $this->assertCount(1, $this->email($this->ahmad->user));
        $this->assertStringContainsString('Sertifikat magang Anda sudah terbit', $this->email($this->ahmad->user)[0]);
        $this->get($this->lonceng($this->ahmad->user, 'certificate_issued')['url'])->assertOk()->assertSee('Unduh Sertifikat Magang');

        $this->artisan('certificate:notify-issued')->assertSuccessful();
        $this->assertCount(1, $this->email($this->ahmad->user));
    }

    public function test_sertifikat_bertanggal_nanti_dikabarkan_saat_tanggalnya_tiba(): void
    {
        $this->actingAs($this->rudy->user)->post('/mentor/certificates', $this->nilai(now()->addDays(3)->toDateString(), ['intern_id' => $this->ahmad->id]))->assertRedirect();
        $this->artisan('certificate:notify-issued');
        $this->assertSame([], $this->email($this->ahmad->user));

        Carbon::setTestNow(now()->addDays(3)->setTime(8, 0));
        $this->artisan('certificate:notify-issued');
        $this->artisan('certificate:notify-issued');
        $this->assertCount(1, $this->email($this->ahmad->user));
    }

    public function test_sertifikat_kantor_yang_berkasnya_belum_lengkap_ditunda(): void
    {
        Storage::fake('local');
        [, , $kantor] = $this->makeKantor('Kantor Jakarta', 'Asia/Jakarta');
        $this->kantorUji = $kantor;
        $tim = $this->makeTeam('Tim Jakarta');
        $peserta = $this->makeIntern('Peserta Jakarta', $this->makeMentor('Mentor Jakarta', $tim), $tim);
        $this->kantorUji = null;

        $sertifikat = $this->sertifikat($peserta, now()->toDateString());
        $this->assertSame($kantor->id, $sertifikat->tenant_id);
        $this->artisan('certificate:notify-issued');
        $this->assertSame([], $this->email($peserta->user));
        $this->assertNull($sertifikat->fresh()->notified_at);

        Storage::disk('local')->put('sertifikat/ttd.png', 'x');
        $kantor->update(['sertifikat_ttd' => 'sertifikat/ttd.png', 'sertifikat_nama_ttd' => 'Pimpinan', 'sertifikat_jabatan_ttd' => 'Direktur']);
        $this->artisan('certificate:notify-issued');
        $this->assertCount(1, $this->email($peserta->user));
    }
}
