<?php

namespace Tests\Feature;

use App\Models\Industri;
use App\Models\Institusi;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\DeadlineExtendedNotification;
use App\Notifications\TaskAssignedNotification;
use App\Services\MitraVerifikasiService;
use App\Services\MagangNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Tests\Concerns\WorkspaceScenario;
use Tests\TestCase;

/** Email dan lonceng untuk pengajuan magang dan keputusan akun mitra, serta jam deadline menurut zona kantor. */
class EmailPengajuanTest extends TestCase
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
        [$this->pengelola, $this->industri, $this->kantor] = $this->makeKantor('Kantor Jakarta', 'Asia/Jakarta');

        $this->kampus = $this->makeUser('institusi', 'Kampus Uji');
        $this->institusi = Institusi::create([
            'user_id' => $this->kampus->id, 'nama_institusi' => 'Kampus Uji', 'jenis_institusi' => 'kampus',
            'nomor_identitas' => '091001', 'no_hp' => '0812345678', 'is_active' => true,
        ]);
        $this->institusi->forceFill(['status' => 'disetujui'])->save();
    }

    /** @return array<int, string> "subjek + isi" email yang diterima user */
    private function email(User $user): array
    {
        return app('mailer')->getSymfonyTransport()->messages()
            ->filter(fn ($m) => collect($m->getEnvelope()->getRecipients())->contains(fn ($r) => $r->getAddress() === $user->email))
            ->map(fn ($m) => $m->getOriginalMessage()->getSubject() . "\n" . $m->getOriginalMessage()->getTextBody())
            ->values()->all();
    }

    private function lowongan(?Industri $industri = null): Lowongan
    {
        return Lowongan::create([
            'industri_id' => ($industri ?? $this->industri)->id, 'judul_lowongan' => 'Magang Web', 'posisi_magang' => 'Frontend', 'divisi' => 'IT',
            'deskripsi_pekerjaan' => 'x', 'requirements' => 'x', 'fasilitas' => 'x', 'kuota_peserta' => 5, 'status' => 'dibuka', 'status_verifikasi' => 'disetujui',
        ]);
    }

    private function pengajuan(?Lowongan $lowongan): Pengajuan
    {
        return Pengajuan::create([
            'institusi_id' => $this->institusi->id, 'lowongan_id' => $lowongan?->id, 'surat_path' => 'uji.pdf', 'status' => 'pending', 'no_surat' => '7/UJI/2026',
        ]);
    }

    public function test_pengajuan_baru_hanya_dikabarkan_ke_pengelola_kantor_tujuan(): void
    {
        $this->actingAs($this->kampus)->post('/institusi/pengajuan', [
            'surat_magang' => UploadedFile::fake()->create('surat.pdf', 5, 'application/pdf'), 'lowongan_id' => $this->lowongan()->id,
            'start_date' => '2027-01-04', 'end_date' => '2027-03-21', 'keperluan' => 'Magang', 'no_surat' => '1/UJI/2026', 'tujuan_surat' => 'Pimpinan',
            'name' => ['Ani', 'Badu'], 'email' => ['ani@test.local', 'badu@test.local'], 'jurusan' => ['TI', 'TI'],
            'jenis_kelamin' => ['P', 'L'], 'no_telp' => ['0812', '0813'], 'izin_data' => '1',
        ])->assertRedirect(route('institusi.pengajuan.index'));

        $pengajuan = Pengajuan::latest('id')->firstOrFail();
        @unlink(storage_path('app/private/' . $pengajuan->surat_path));

        $email = $this->email($this->pengelola);
        $this->assertCount(1, $email);
        foreach (['Pengajuan magang baru dari Kampus Uji', '2 peserta', 'Magang Web', '4 Januari 2027', "/industri/pengajuan/{$pengajuan->id}"] as $teks) {
            $this->assertStringContainsString($teks, $email[0]);
        }
        $this->assertSame([], $this->email($this->admin));
        $this->assertSame(0, $this->admin->notifications()->where('data->kind', 'pengajuan_submitted')->count());

        $n = $this->actingAs($this->pengelola)->getJson('/notifications')->assertOk()->json('data.0');
        $this->assertSame('pengajuan_submitted', $n['type']);
        $this->assertSame('2 peserta · Magang Web', $n['body']);
        $this->get($n['url'])->assertOk();
    }

    public function test_pengajuan_tanpa_lowongan_dikabarkan_ke_admin_bblsdm(): void
    {
        $pengajuan = $this->pengajuan(null);
        app(MagangNotifier::class)->diajukan($pengajuan);

        $this->assertStringContainsString("/admin/pengajuan/{$pengajuan->id}", $this->email($this->admin)[0]);
        $this->assertSame([], $this->email($this->pengelola));
    }

    public function test_keputusan_pengajuan_dikabarkan_ke_kampus(): void
    {
        $lowongan = $this->lowongan();
        $kasus = [
            'approved' => 'Pengajuan magang diterima',
            'rejected' => 'Pengajuan magang ditolak',
            'revised' => 'Pengajuan magang perlu diperbaiki',
        ];

        foreach ($kasus as $status => $judul) {
            $pengajuan = $this->pengajuan($lowongan);
            $this->actingAs($this->pengelola)
                ->putJson("/industri/pengajuan/{$pengajuan->id}/update-status", ['status' => $status, 'admin_note' => 'Surat belum ditandatangani'])
                ->assertOk();

            $email = last($this->email($this->kampus));
            $this->assertStringStartsWith($judul, $email);
            $this->assertStringContainsString('Kantor Jakarta', $email);
            $this->assertStringContainsString("/institusi/pengajuan/{$pengajuan->id}", $email);
            $this->assertSame($status !== 'approved', str_contains($email, 'Surat belum ditandatangani'));
            $this->assertSame($status === 'rejected', str_contains($email, 'Alasan: Surat belum ditandatangani'));
        }

        $this->assertCount(3, $this->email($this->kampus));

        $n = $this->actingAs($this->kampus)->getJson('/notifications?category=pengajuan')->assertOk()->assertJsonCount(3, 'data')->json('data.0');
        $this->assertSame('pengajuan_reviewed', $n['type']);
        $this->get($n['url'])->assertOk();

        // Status yang sudah final ditolak server, jadi tidak ada email kedua.
        $final = Pengajuan::where('status', 'approved')->firstOrFail();
        $this->actingAs($this->pengelola)->putJson("/industri/pengajuan/{$final->id}/update-status", ['status' => 'rejected'])->assertUnprocessable();
        $this->assertCount(3, $this->email($this->kampus));
    }

    public function test_menolak_wajib_menyertakan_alasan_yang_dilihat_kampus(): void
    {
        \Spatie\Permission\Models\Permission::findOrCreate('manage_pengajuan', 'web');
        $this->admin->givePermissionTo('manage_pengajuan');
        $pusat = $this->pengajuan(null);
        $pusat->forceFill(['tenant_id' => Tenant::pusat()->id])->save();
        $industri = $this->pengajuan($this->lowongan());

        foreach ([[$this->admin, 'admin', $pusat], [$this->pengelola, 'industri', $industri]] as [$akun, $menu, $pengajuan]) {
            $url = "/{$menu}/pengajuan/{$pengajuan->id}";
            $this->actingAs($akun)->putJson("{$url}/update-status", ['status' => 'rejected', 'admin_note' => '  '])
                ->assertUnprocessable()->assertJsonPath('errors.admin_note.0', 'Isi alasan penolakan.');
            $this->assertSame('pending', $pengajuan->fresh()->status);

            $this->putJson("{$url}/update-status", ['status' => 'rejected', 'admin_note' => 'Periode <b>bentrok</b>'])->assertOk();
            $this->get($url)->assertOk()->assertSee('Alasan Penolakan')->assertSee('Periode <b>bentrok</b>');
            $this->actingAs($this->kampus)->get("/institusi/pengajuan/{$pengajuan->id}")
                ->assertOk()->assertSee('Alasan Penolakan')->assertSee('Periode <b>bentrok</b>');

            $pesan = app(\App\Services\PengajuanWhatsappService::class)->buildMessage($pengajuan->fresh());
            $this->assertStringContainsString("dengan alasan:\nPeriode <b>bentrok</b>", $pesan);
            $this->assertStringNotContainsString('sudah terpenuhi', $pesan);
        }
    }

    public function test_keputusan_admin_bblsdm_dikabarkan_dan_mengikuti_pengaturan_email(): void
    {
        $ubah = fn (Pengajuan $p) => $this->actingAs($this->admin)
            ->putJson("/admin/pengajuan/{$p->id}/update-status", ['status' => 'approved', 'nomor_surat_balasan' => 'B-1']);
        $pusat = Tenant::pusat();

        $pengajuan = $this->pengajuan(null);
        $pengajuan->forceFill(['tenant_id' => $pusat->id])->save();
        \Spatie\Permission\Models\Permission::findOrCreate('manage_pengajuan', 'web');
        $this->admin->givePermissionTo('manage_pengajuan');
        // Halaman admin membuka WhatsApp dari whatsapp.url di jawaban ini.
        $this->assertStringStartsWith('https://wa.me/62812345678?text=', $ubah($pengajuan)->assertOk()->json('whatsapp.url'));
        $this->get("/admin/pengajuan/{$pengajuan->id}")->assertOk()->assertSee('data.whatsapp?.url', false);
        $this->assertStringContainsString($pusat->nama_tenant, $this->email($this->kampus)[0]);

        $this->actingAs($this->kampus)->putJson('/notifications/preferences', ['types' => ['pengajuan_reviewed' => ['email' => false]]])->assertOk();
        $kedua = $this->pengajuan(null);
        $kedua->forceFill(['tenant_id' => $pusat->id])->save();
        $ubah($kedua)->assertOk();

        $this->assertCount(1, $this->email($this->kampus));
        $this->assertSame(2, $this->kampus->notifications()->where('data->kind', 'pengajuan_reviewed')->count());
    }

    public function test_keputusan_akun_mitra_dikirim_lewat_email(): void
    {
        $layanan = app(MitraVerifikasiService::class);

        $this->institusi->forceFill(['status' => 'pending'])->save();
        $layanan->tolak($this->institusi, $this->admin, 'Nomor identitas tidak sesuai');
        $this->assertStringContainsString('Alasan: Nomor identitas tidak sesuai', $this->email($this->kampus)[0]);

        $this->industri->forceFill(['status' => 'pending'])->save();
        $layanan->setujui($this->industri, $this->admin);
        $this->assertStringContainsString('Akun mitra Anda disetujui', $this->email($this->pengelola)[0]);
        $this->assertStringContainsString('/mitra/verifikasi', $this->email($this->pengelola)[0]);
    }

    public function test_jam_deadline_di_email_dan_lonceng_mengikuti_zona_kantor(): void
    {
        $this->kantorUji = $this->kantor;
        $tim = $this->makeTeam('Tim Jakarta');
        $mentor = $this->makeMentor('Mentor Jakarta', $tim);
        $peserta = $this->makeIntern('Peserta Jakarta', $mentor, $tim);
        $this->kantorUji = null;

        // 5 Januari 23:30 WIB = 6 Januari 00:30 WITA
        $this->postTask($mentor->user, $this->internSpace($peserta), ['assignee_ids' => [$peserta->id], 'due_at' => '2027-01-05T16:30:00Z'])->assertCreated();
        $this->assertStringContainsString('5 Januari 2027 23:30 WIB', $this->email($peserta->user)[0]);

        $n = collect($this->actingAs($peserta->user)->getJson('/notifications')->json('data'))->firstWhere('type', 'task_assigned');
        $this->assertStringContainsString('5 Jan', $n['body']);

        $tugas = Task::latest('id')->firstOrFail();
        $baris = implode("\n", (new DeadlineExtendedNotification($tugas, $mentor->user, Carbon::parse('2027-01-04T10:00:00Z'), null))->toMail($peserta->user)->introLines);
        $this->assertStringContainsString('Deadline lama: 4 Januari 2027 17:00 WIB. Deadline baru: 5 Januari 2027 23:30 WIB.', $baris);

        // Kantor BBLSDM tetap WITA.
        $this->makeTaskForAhmad(['due_at' => '2027-01-05T09:00:00Z']);
        $this->assertStringContainsString('5 Januari 2027 17:00 WITA', $this->email($this->ahmad->user)[0]);
        $this->assertSame(1, $this->notificationCount($this->ahmad->user, TaskAssignedNotification::class));
    }
}
