<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\FinalReport;
use App\Models\Logbook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\WorkspaceScenario;
use Tests\TestCase;

/**
 * Endpoint API mobile yang menyusul versi web: dashboard, laporan akhir, testimoni,
 * sertifikat, leaderboard, dokumen izin, notifikasi, dan sertifikat mentor.
 * Skenario: Rudy membimbing Ahmad; Siti dibimbing mentor lain (Tasmil).
 */
class MobileApiTest extends TestCase
{
    use RefreshDatabase, WorkspaceScenario;

    /** @var string[] berkas yang dibuat selama test, dihapus di tearDown */
    private array $createdFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpScenario();
    }

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function as(User $user): static
    {
        Sanctum::actingAs($user);

        return $this;
    }

    private function scores(array $extra = []): array
    {
        return $extra + [
            'issue_date' => now()->addDays(10)->toDateString(),
            'discipline_attendance' => 90,
            'responsibility' => 85,
            'teamwork_communication' => 80,
            'technical_skill' => 95,
            'work_ethic' => 88,
            'initiative_creativity' => 87,
        ];
    }

    private function trackReportFiles(FinalReport $report): void
    {
        foreach (array_filter([$report->file_path, ...array_column((array) $report->project_files, 'path')]) as $path) {
            $this->createdFiles[] = storage_path('app/private/' . $path);
        }
    }

    // ── Intern ──────────────────────────────────────────────────────────

    public function test_dashboard_intern(): void
    {
        Attendance::create(['intern_id' => $this->ahmad->id, 'date' => now()->subDay()->toDateString(), 'status' => 'izin']);

        $this->as($this->ahmad->user)->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.intern.id', $this->ahmad->id)
            ->assertJsonPath('data.attendance_summary.izin', 1)
            ->assertJsonPath('data.final_report.submitted', false)
            ->assertJsonStructure(['data' => ['micro_skill', 'top_micro_skills', 'today_sharing_sessions', 'alerts']]);
    }

    public function test_mentor_tidak_bisa_memakai_endpoint_intern(): void
    {
        $this->as($this->rudy->user)->getJson('/api/dashboard')->assertForbidden();
        $this->as($this->rudy->user)->getJson('/api/report')->assertForbidden();
    }

    public function test_alur_laporan_akhir_dan_testimoni(): void
    {
        $this->as($this->ahmad->user)->getJson('/api/report')
            ->assertOk()->assertJsonPath('data', null)->assertJsonPath('can_submit', true);

        // Link dari domain tidak diizinkan ditolak.
        $this->postJson('/api/report', [
            'file' => UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf'),
            'project_links' => ['https://contoh-situs-lain.com/repo'],
        ])->assertStatus(422);
        $this->assertSame(0, FinalReport::count());

        $res = $this->postJson('/api/report', [
            'file' => UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf'),
            'project_files' => [UploadedFile::fake()->create('proyek.zip', 50, 'application/zip')],
            'project_links' => ['https://github.com/ahmad/proyek'],
            'activities' => [['description' => 'Membangun API']],
        ])->assertCreated()->assertJsonPath('data.status', 'pending');

        $report = FinalReport::firstOrFail();
        $this->trackReportFiles($report);
        $this->assertSame($this->ahmad->id, $report->intern_id);
        $this->assertCount(1, $report->project_files);
        $this->assertFileExists(storage_path('app/private/' . $report->file_path));

        // Tidak bisa upload dua kali.
        $this->postJson('/api/report', ['file' => UploadedFile::fake()->create('lagi.pdf', 10, 'application/pdf')])
            ->assertStatus(422);

        // Unduh berkas sendiri.
        $this->get('/api/report/' . $report->id . '/download')->assertOk();
        $this->getJson('/api/report/' . $report->id . '/download?path=../../.env')->assertNotFound();

        // Testimoni.
        $this->postJson('/api/report/' . $report->id . '/testimonial', ['testimony' => 'pendek'])->assertStatus(422);
        $this->postJson('/api/report/' . $report->id . '/testimonial', ['testimony' => 'Magang di sini sangat bermanfaat untuk karier saya.'])
            ->assertOk()->assertJsonPath('message', 'Testimoni berhasil disimpan.');

        // Setelah dinilai mentor (approved), laporan terkunci.
        $report->update(['status' => 'approved', 'needs_revision' => false]);
        $this->postJson('/api/report/' . $report->id, ['project_links' => []])->assertStatus(422);

        // Mentor minta revisi: boleh diperbarui lagi dan status kembali pending.
        $report->update(['needs_revision' => true]);
        $this->postJson('/api/report/' . $report->id, [
            'file' => UploadedFile::fake()->create('revisi.pdf', 100, 'application/pdf'),
        ])->assertOk()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.needs_revision', false);
        $this->trackReportFiles($report->fresh());
        $this->assertSame('revisi.pdf', $report->fresh()->file_name);
    }

    public function test_laporan_milik_intern_lain_tidak_bisa_diakses(): void
    {
        $milikSiti = FinalReport::create([
            'intern_id' => $this->siti->id, 'file_path' => 'final-reports/x.pdf', 'file_name' => 'x.pdf',
            'status' => 'pending', 'submitted_at' => now(),
        ]);

        $this->as($this->ahmad->user);
        $this->getJson('/api/report/' . $milikSiti->id . '/download')->assertNotFound();
        $this->postJson('/api/report/' . $milikSiti->id . '/testimonial', ['testimony' => str_repeat('a', 30)])->assertNotFound();
        $this->postJson('/api/report/' . $milikSiti->id, [])->assertNotFound();
    }

    public function test_sertifikat_intern_baru_terlihat_setelah_terbit(): void
    {
        $this->as($this->ahmad->user)->getJson('/api/certificate')->assertOk()->assertJsonPath('data', null);

        $cert = Certificate::create(['intern_id' => $this->ahmad->id, 'certificate_number' => 'CERT-UJI-1', 'issue_date' => now()->addDays(5)]);

        $this->getJson('/api/certificate')
            ->assertOk()
            ->assertJsonPath('data.is_released', false)
            ->assertJsonPath('data.score', null)
            ->assertJsonPath('data.download_url', null);
        $this->getJson('/api/certificate/' . $cert->id . '/download')->assertForbidden();

        $milikSiti = Certificate::create(['intern_id' => $this->siti->id, 'certificate_number' => 'CERT-UJI-2', 'issue_date' => now()->subDay()]);
        $this->getJson('/api/certificate/' . $milikSiti->id . '/download')->assertNotFound();
    }

    public function test_leaderboard_micro_skill_intern(): void
    {
        $this->as($this->ahmad->user)->getJson('/api/micro-skills/leaderboard?status=active')
            ->assertOk()
            ->assertJsonPath('me.intern_id', $this->ahmad->id)
            ->assertJsonStructure(['data' => [['rank', 'intern_id', 'name', 'total', 'is_me']], 'meta']);
    }

    public function test_detail_logbook_hanya_milik_sendiri(): void
    {
        $own = Logbook::create(['intern_id' => $this->ahmad->id, 'date' => now()->toDateString(), 'activity' => 'Belajar Laravel']);
        $other = Logbook::create(['intern_id' => $this->siti->id, 'date' => now()->toDateString(), 'activity' => 'Rahasia']);

        $this->as($this->ahmad->user);
        $this->getJson('/api/logbooks/' . $own->id)->assertOk()->assertJsonPath('data.activity', 'Belajar Laravel');
        $this->getJson('/api/logbooks/' . $other->id)->assertNotFound();
    }

    public function test_logbook_bisa_ditautkan_ke_tugas_workspace(): void
    {
        $taskAhmad = $this->makeTaskForAhmad(['title' => 'Bangun API logbook']);
        $taskSiti = $this->postTask($this->tasmil->user, $this->spSiti, ['assignee_ids' => [$this->siti->id]])->assertCreated()->json('data.0.id');

        $this->as($this->ahmad->user);

        // Pilihan tugas hanya tugas milik sendiri.
        $this->getJson('/api/logbooks/tasks')
            ->assertOk()
            ->assertJsonPath('data.0.id', $taskAhmad)
            ->assertJsonPath('data.0.title', 'Bangun API logbook')
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data' => [['id', 'code', 'title', 'workspace_id', 'status', 'status_label', 'due_at']]]);

        // Tugas orang lain ditolak.
        $this->postJson('/api/logbooks', ['date' => now()->toDateString(), 'activity' => 'Kerja', 'task_id' => $taskSiti])
            ->assertStatus(422)->assertJsonValidationErrors('task_id');

        $id = $this->postJson('/api/logbooks', ['date' => now()->toDateString(), 'activity' => 'Kerja API', 'task_id' => $taskAhmad])
            ->assertOk()
            ->assertJsonPath('data.task.id', $taskAhmad)
            ->json('data.id');

        $this->getJson('/api/logbooks')->assertOk()->assertJsonPath('data.0.task.id', $taskAhmad);
        $this->getJson('/api/logbooks/' . $id)->assertOk()->assertJsonPath('data.task.title', 'Bangun API logbook');

        // Edit tanpa task_id: tautan lama dipertahankan. Kirim null: tautan dilepas.
        $this->putJson('/api/logbooks/' . $id, ['date' => now()->toDateString(), 'activity' => 'Revisi'])
            ->assertOk()->assertJsonPath('data.task.id', $taskAhmad);
        $this->putJson('/api/logbooks/' . $id, ['date' => now()->toDateString(), 'activity' => 'Revisi', 'task_id' => null])
            ->assertOk()->assertJsonPath('data.task', null);

        // Mentor melihat tugas yang tertaut.
        Logbook::whereKey($id)->update(['task_id' => $taskAhmad]);
        $this->as($this->rudy->user)->getJson('/api/mentor/logbooks/' . $id)
            ->assertOk()->assertJsonPath('data.task.id', $taskAhmad);
        $this->getJson('/api/mentor/logbooks')->assertOk()->assertJsonPath('data.0.task.id', $taskAhmad);
    }

    public function test_dokumen_izin_hanya_milik_sendiri(): void
    {
        Storage::disk('local')->put('private/attendance-documents/uji-ahmad.pdf', '%PDF-1.4 uji');
        Storage::disk('local')->put('private/attendance-documents/uji-siti.pdf', '%PDF-1.4 uji');
        $this->createdFiles[] = storage_path('app/private/attendance-documents/uji-ahmad.pdf');
        $this->createdFiles[] = storage_path('app/private/attendance-documents/uji-siti.pdf');

        Attendance::create(['intern_id' => $this->ahmad->id, 'date' => now()->subDays(2)->toDateString(), 'status' => 'sakit', 'document_path' => 'private/attendance-documents/uji-ahmad.pdf']);
        Attendance::create(['intern_id' => $this->siti->id, 'date' => now()->subDays(2)->toDateString(), 'status' => 'sakit', 'document_path' => 'private/attendance-documents/uji-siti.pdf']);

        $this->as($this->ahmad->user);
        $this->get('/api/attendance/document/uji-ahmad.pdf')->assertOk();
        $this->getJson('/api/attendance/document/uji-siti.pdf')->assertForbidden();
    }

    // ── Bersama ─────────────────────────────────────────────────────────

    public function test_notifikasi_via_api_selalu_json(): void
    {
        foreach ([$this->ahmad->user, $this->rudy->user] as $user) {
            // Tanpa header Accept pun dibalas JSON.
            $this->as($user)->get('/api/notifications')
                ->assertOk()
                ->assertJsonStructure(['unread_count', 'data', 'meta']);
            $this->post('/api/notifications/read-all')->assertOk()->assertJsonPath('unread_count', 0);
            $this->get('/api/notifications/preferences')->assertOk()->assertJsonStructure(['data' => ['types']]);
        }
    }

    public function test_ubah_profil_intern_ikut_mengubah_nama_peserta(): void
    {
        $this->as($this->ahmad->user)->postJson('/api/profile/update', [
            'name' => 'Ahmad Fauzi Baru',
            'email' => $this->ahmad->user->email,
            'phone' => '08123',
        ])->assertOk();

        $this->assertSame('Ahmad Fauzi Baru', $this->ahmad->fresh()->name);
        $this->assertSame('08123', $this->ahmad->fresh()->phone);
        $this->assertSame('Ahmad Fauzi Baru', $this->ahmad->user->fresh()->name);
    }

    public function test_cek_hari_libur(): void
    {
        $this->as($this->ahmad->user)->getJson('/api/holiday/check?date=2026-08-17')
            ->assertOk()
            ->assertJsonPath('date', '2026-08-17')
            ->assertJsonStructure(['is_holiday', 'is_weekend', 'is_national_holiday', 'holiday_name']);
    }

    // ── Mentor ──────────────────────────────────────────────────────────

    public function test_mentor_mengelola_sertifikat_bimbingan_sendiri(): void
    {
        $this->as($this->rudy->user);

        $this->getJson('/api/mentor/certificates')
            ->assertOk()
            ->assertJsonPath('interns_without_certificate.0.id', $this->ahmad->id)
            ->assertJsonCount(1, 'interns_without_certificate');

        $this->getJson('/api/mentor/certificates/form?intern_id=' . $this->ahmad->id)
            ->assertOk()->assertJsonPath('data.mode', 'create');
        $this->getJson('/api/mentor/certificates/form?intern_id=' . $this->siti->id)->assertNotFound();

        // Intern mentor lain ditolak.
        $this->postJson('/api/mentor/certificates', $this->scores(['intern_id' => $this->siti->id]))->assertNotFound();
        $this->assertSame(0, Certificate::count());

        $id = $this->postJson('/api/mentor/certificates', $this->scores(['intern_id' => $this->ahmad->id]))
            ->assertCreated()
            ->assertJsonPath('data.score.technical_skill', 95)
            ->assertJsonPath('data.is_editable', true)
            ->json('data.id');

        // Tidak boleh dobel.
        $this->postJson('/api/mentor/certificates', $this->scores(['intern_id' => $this->ahmad->id]))->assertStatus(422);

        $this->putJson('/api/mentor/certificates/' . $id, $this->scores(['technical_skill' => 70]))
            ->assertOk()->assertJsonPath('data.score.technical_skill', 70);

        // Setelah terbit tidak bisa diubah.
        Certificate::whereKey($id)->update(['issue_date' => now()->subDay()->toDateString()]);
        $this->putJson('/api/mentor/certificates/' . $id, $this->scores())->assertStatus(422);

        $milikSiti = Certificate::create(['intern_id' => $this->siti->id, 'certificate_number' => 'CERT-UJI-S', 'issue_date' => now()->addDays(3)]);
        $this->getJson('/api/mentor/certificates/' . $milikSiti->id)->assertNotFound();
        $this->putJson('/api/mentor/certificates/' . $milikSiti->id, $this->scores())->assertNotFound();
        $this->getJson('/api/mentor/certificates/' . $milikSiti->id . '/download')->assertNotFound();
    }

    public function test_mentor_search_suggest_hanya_bimbingan_sendiri(): void
    {
        $this->as($this->rudy->user);

        $this->getJson('/api/mentor/interns/search-suggest?q=Ahmad')
            ->assertOk()->assertJsonPath('data.active.0.id', $this->ahmad->id);
        $this->getJson('/api/mentor/interns/search-suggest?q=Siti')
            ->assertOk()->assertJsonCount(0, 'data.active')->assertJsonCount(0, 'data.alumni');
    }

    public function test_intern_tidak_bisa_memakai_endpoint_sertifikat_mentor(): void
    {
        $this->as($this->ahmad->user)->getJson('/api/mentor/certificates')->assertForbidden();
    }
}
