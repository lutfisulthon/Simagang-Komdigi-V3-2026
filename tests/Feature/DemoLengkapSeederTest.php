<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoLengkapSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DemoLengkapSeederTest extends TestCase
{
    use RefreshDatabase;

    private const TABEL = [
        'users', 'industris', 'institusis', 'mitra_verifications', 'teams', 'mentors', 'interns', 'lowongans', 'pengajuans', 'pengajuan_details',
        'attendances', 'logbooks', 'mentor_comments', 'micro_skills', 'micro_skill_submissions', 'final_reports', 'testimonials', 'certificates',
        'certificate_scores', 'workspaces', 'workspace_members', 'channels', 'messages', 'message_reactions', 'epics', 'sprints', 'tasks',
        'task_assignees', 'task_checklist_items', 'task_comments', 'task_activities', 'task_labels', 'public_chat_messages', 'public_chat_members',
        'sharing_sessions', 'activity_posts', 'hari_liburs', 'notifications',
    ];

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = sys_get_temp_dir() . '/simagang-demo-' . uniqid();
        $this->app->useStoragePath($this->folder);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    private function jumlah(): array
    {
        return collect(self::TABEL)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
    }

    public function test_mengisi_semua_fitur_dan_aman_dijalankan_ulang(): void
    {
        Mail::fake();
        $this->travelTo(\Carbon\Carbon::parse('2026-12-23 10:00:00', 'Asia/Makassar'));
        $this->seed(DemoLengkapSeeder::class);
        $pertama = $this->jumlah();

        $this->assertSame([], array_keys(array_filter($pertama, fn ($n) => $n === 0)), 'Tabel ini masih kosong.');
        $this->assertGreaterThanOrEqual(21, DB::table('interns')->count());
        $this->assertSame(3, DB::table('interns')->distinct()->count('tenant_id'));
        foreach (['users', 'interns', 'attendances', 'logbooks', 'tasks', 'channels', 'workspaces', 'public_chat_messages', 'sharing_sessions', 'activity_posts'] as $t) {
            $kosong = DB::table($t)->whereNull('tenant_id')->when($t === 'users', fn ($q) => $q->whereNotIn('email', DB::table('institusis')->join('users', 'users.id', '=', 'user_id')->pluck('email')))->count();
            $this->assertLessThanOrEqual($t === 'users' ? 4 : 0, $kosong, "{$t} tanpa kantor"); // 3 mitra belum disetujui + super admin
        }

        $this->assertTrue(User::where('email', 'admin@simagang.com')->sole()->can('manage_attendance'));

        // Berkas privat dibuka lewat rute unduhan, bukan folder publik.
        $laporan = \App\Models\FinalReport::withoutGlobalScopes()->with('intern.mentor.user')->where('status', 'pending')->firstOrFail();
        $this->actingAs($laporan->intern->mentor->user)->get(route('mentor.intern.show', $laporan->intern))->assertOk()
            ->assertSee(route('download', ['path' => $laporan->file_path]))->assertDontSee('storage/final-reports');
        $revisi = \App\Models\Pengajuan::withoutGlobalScopes()->with('institusi.user')->where('status', 'revised')->firstOrFail();
        auth()->forgetGuards();
        $this->actingAs($revisi->institusi->user)->get(route('institusi.pengajuan.edit', $revisi))->assertOk()
            ->assertSee(route('pengajuan.surat', $revisi))->assertDontSee('storage/surat_magang');
        auth()->forgetGuards();

        // Password yang sudah diganti pengguna tidak ditimpa.
        $mentor = User::where('email', 'dian.permatasari@simagang.test')->sole();
        $mentor->forceFill(['password' => 'sudah-diganti'])->save();
        $hash = $mentor->fresh()->password;

        $this->seed(DemoLengkapSeeder::class);
        $this->assertSame($pertama, $this->jumlah());
        $this->assertSame($hash, $mentor->fresh()->password);
        Mail::assertNothingOutgoing();
    }

    public function test_menolak_berjalan_di_produksi(): void
    {
        $this->app['env'] = 'production';
        (new DemoLengkapSeeder)->setContainer($this->app)->run();
        $this->app['env'] = 'testing';

        $this->assertSame(0, User::count());
    }
}
