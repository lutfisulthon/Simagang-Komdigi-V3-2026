<?php

namespace Tests\Feature;

use App\Models\ActivityPost;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\CertificateScore;
use App\Models\Channel;
use App\Models\Intern;
use App\Models\Mentor;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\InternJoinedTeamNotification;
use App\Notifications\InternWithoutMentorNotification;
use App\Services\CertificatePdfService;
use App\Services\TimeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\WorkspaceScenario;
use Tests\TestCase;

/** Pengumuman, Aktivitas, zona waktu, sertifikat, dan notifikasi dipisah per kantor. */
class IsolasiKantorTest extends TestCase
{
    use RefreshDatabase, WorkspaceScenario;

    private User $pengelola;
    private Tenant $jayapura;
    private Mentor $mentorJ;
    private Intern $internJ;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpScenario();

        [$this->pengelola, , $this->jayapura] = $this->makeKantor('Kantor Jayapura', 'Asia/Jayapura');
        $this->kantorUji = $this->jayapura;
        $tim = $this->makeTeam('Tim Papua');
        $this->mentorJ = $this->makeMentor('Mentor Papua', $tim);
        $this->internJ = $this->makeIntern('Intern Papua', $this->mentorJ, $tim);
        $this->kantorUji = null;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ── Pengumuman ──

    private function pengumuman(Tenant $t): Channel
    {
        return Channel::whereNull('workspace_id')->where('type', 'announcement')->where('tenant_id', $t->id)->sole();
    }

    public function test_pengumuman_dipisah_per_kantor(): void
    {
        $papua = $this->pengumuman($this->jayapura);
        $pusat = $this->pengumuman(Tenant::pusat());
        $this->assertEqualsCanonicalizing([$this->mentorJ->user_id, $this->internJ->user_id], $papua->members()->pluck('users.id')->all());
        $this->assertFalse($pusat->members()->whereKey($this->internJ->user_id)->exists());

        $this->actingAs($this->mentorJ->user)->postJson("/workspace/channels/{$papua->id}/messages", ['body' => 'Khusus Papua'])->assertCreated();
        $this->actingAs($this->internJ->user)->getJson("/workspace/channels/{$papua->id}/messages")->assertOk()->assertSee('Khusus Papua');
        $this->actingAs($this->ahmad->user)->getJson("/workspace/channels/{$papua->id}/messages")->assertForbidden();
        $this->actingAs($this->rudy->user)->postJson("/workspace/channels/{$papua->id}/messages", ['body' => 'x'])->assertForbidden();
        $this->actingAs($this->mentorJ->user)->postJson("/workspace/channels/{$pusat->id}/messages", ['body' => 'x'])->assertForbidden();

        $this->assertSame(1, $this->internJ->user->notifications()->where('data->kind', 'announcement')->count());
        $this->assertSame(0, $this->ahmad->user->notifications()->where('data->kind', 'announcement')->count());
        $this->actingAs($this->admin)->getJson("/workspace/channels/{$papua->id}/messages")->assertForbidden();
        $this->actingAs($this->pengelola)->getJson("/workspace/channels/{$papua->id}/messages")->assertOk();
    }

    public function test_workspace_hanya_menampilkan_pengumuman_kantornya(): void
    {
        $ids = fn ($ws, $u) => collect(app(\App\Services\WorkspacePresenter::class)->channels($ws, $u))->where('type', 'announcement')->pluck('id')->all();

        $this->assertSame([$this->pengumuman($this->jayapura)->id], $ids($this->internSpace($this->internJ), $this->pengelola));
        $this->assertSame([$this->pengumuman(Tenant::pusat())->id], $ids($this->wsGta, $this->admin));
    }

    // ── Notifikasi pengelola ──

    public function test_kabar_peserta_masuk_ke_pengelola_kantornya_saja(): void
    {
        $punya = fn (User $u, string $kelas, Intern $i) => $u->notifications()->where('type', $kelas)->where('data->intern_id', $i->id)->exists();

        $this->assertTrue($punya($this->pengelola, InternJoinedTeamNotification::class, $this->internJ));
        $this->assertFalse($punya($this->admin, InternJoinedTeamNotification::class, $this->internJ));
        $this->assertTrue($punya($this->admin, InternJoinedTeamNotification::class, $this->ahmad));
        $this->assertFalse($punya($this->pengelola, InternJoinedTeamNotification::class, $this->ahmad));

        $this->kantorUji = $this->jayapura;
        $tanpaMentor = $this->makeIntern('Tanpa Mentor');
        $this->assertTrue($punya($this->pengelola, InternWithoutMentorNotification::class, $tanpaMentor));
        $this->assertFalse($punya($this->admin, InternWithoutMentorNotification::class, $tanpaMentor));

        $url = $this->actingAs($this->pengelola)->getJson('/notifications')->assertOk()->json('data.0.url');
        $this->assertStringEndsWith('/industri/intern', $url);
    }

    // ── Aktivitas ──

    public function test_aktivitas_dikelola_kantornya_sendiri_dan_diawasi_bblsdm(): void
    {
        $isi = ['title' => 'Kegiatan Papua', 'type' => 'artikel', 'author_name' => 'Tim', 'content' => '<script>alert(1)</script>', 'is_published' => 1];
        $this->actingAs($this->pengelola)->post('/industri/aktivitas', $isi)->assertRedirect(route('industri.aktivitas.index', ['type' => 'artikel']));
        $papua = ActivityPost::withoutGlobalScopes()->sole();
        $this->assertSame($this->jayapura->id, (int) $papua->tenant_id);

        [$lain] = $this->makeKantor('Kantor Jakarta', 'Asia/Jakarta');
        $this->actingAs($lain)->get('/industri/aktivitas')->assertOk()->assertDontSee('Kegiatan Papua');
        $this->actingAs($lain)->get("/industri/aktivitas/{$papua->id}/edit")->assertNotFound();
        $this->actingAs($lain)->put("/industri/aktivitas/{$papua->id}", $isi)->assertNotFound();
        $this->actingAs($lain)->delete("/industri/aktivitas/{$papua->id}")->assertNotFound();

        foreach (['', '/create', "/{$papua->id}", "/{$papua->id}/edit"] as $akhir) {
            $this->actingAs($this->pengelola)->get('/industri/aktivitas' . $akhir)->assertOk()->assertDontSee('/admin/aktivitas', false);
        }

        // BBLSDM melihat semua; isi tulisan kantor lain tidak boleh dijalankan sebagai HTML.
        $this->actingAs($this->admin)->get('/admin/aktivitas')->assertOk()->assertSee('Kegiatan Papua')->assertSee('Kantor Jayapura');
        $this->actingAs($this->admin)->get("/admin/aktivitas/{$papua->id}")->assertOk()->assertDontSee('<script>alert(1)</script>', false);

        // Halaman publik tetap menampilkan semua kantor, juga untuk pengguna yang login di kantor lain.
        $this->actingAs($lain)->get('/aktivitas')->assertOk()->assertSee('Kegiatan Papua');
        $this->actingAs($lain)->get('/aktivitas/' . $papua->slug)->assertOk();

        $this->actingAs($this->admin)->delete("/admin/aktivitas/{$papua->id}")->assertRedirect();
        $this->assertSame(0, ActivityPost::withoutGlobalScopes()->count());
    }

    // ── Zona waktu ──

    public function test_waktu_absensi_mengikuti_zona_kantor(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 23:30:00', 'Asia/Makassar'));

        $this->actingAs($this->internJ->user);
        $this->assertSame('2026-12-23 00:30', TimeService::now()->format('Y-m-d H:i'));
        $this->assertSame('WIT', TimeService::label());

        $this->actingAs($this->ahmad->user);
        $this->assertSame('2026-12-22 23:30', TimeService::now()->format('Y-m-d H:i'));
        $this->assertSame('WITA', TimeService::label());
    }

    public function test_absen_keluar_memakai_jam_setempat(): void
    {
        Storage::fake('local');

        // Rabu 15:30 WITA = 16:30 WIT: kantor Jayapura sudah boleh absen keluar, BBLSDM belum.
        Carbon::setTestNow(Carbon::parse('2026-12-23 15:30:00', 'Asia/Makassar'));

        $keluar = function (Intern $intern) {
            Attendance::create(['intern_id' => $intern->id, 'date' => '2026-12-23', 'status' => 'hadir', 'check_in' => '08:00:00']);

            return $this->actingAs($intern->user)->post(route('intern.attendance.checkout'), ['photo' => UploadedFile::fake()->image('foto.jpg', 20, 20)]);
        };

        $this->assertStringContainsString('16:00 WITA', implode(' ', $keluar($this->ahmad)->getSession()->get('errors')->all()));
        auth()->forgetGuards();
        $keluar($this->internJ)->assertSessionHasNoErrors();

        // Yang tersimpan adalah jam setempat.
        $this->assertStringContainsString('16:30:00', (string) DB::table('attendances')->where('intern_id', $this->internJ->id)->value('check_out'));
    }

    public function test_alfa_ditandai_menurut_zona_kantor(): void
    {
        // 09:30 WITA = 10:30 WIT: batas masuk (10:00) baru lewat di Jayapura.
        Carbon::setTestNow(Carbon::parse('2026-12-23 09:30:00', 'Asia/Makassar'));
        $this->artisan('attendance:mark-alfa')->assertSuccessful();

        $this->assertSame([$this->internJ->id], Attendance::where('status', 'alfa')->pluck('intern_id')->all());

        Carbon::setTestNow(Carbon::parse('2026-12-23 12:05:00', 'Asia/Makassar'));
        $this->artisan('attendance:mark-alfa', ['--zona' => 'Asia/Makassar'])->assertSuccessful();
        $this->assertSame(4, Attendance::where('status', 'alfa')->count());

        $this->artisan('attendance:mark-alfa', ['--zona' => 'Mars/Phobos'])->assertFailed();
    }

    // ── Chat Publik ──

    public function test_chat_publik_dipisah_per_kantor(): void
    {
        $kirim = function (User $u, string $teks, array $lain = []) {
            $this->travel(1)->seconds();

            return $this->actingAs($u)->postJson('/public-chat/messages', ['text' => $teks] + $lain);
        };
        $isi = fn (User $u) => $this->actingAs($u)->getJson('/public-chat/messages')->assertOk();
        $admin = $this->admin;
        $isi($this->internJ->user);
        $isi($this->ahmad->user);

        $papua = $kirim($this->mentorJ->user, 'Halo Papua', ['pin_days' => 7])->assertCreated()->json('message.id');
        $pusat = $kirim($this->rudy->user, 'Halo Makassar')->assertCreated()->json('message.id');
        $kirim($admin, 'Dari admin')->assertCreated();

        $j = $isi($this->internJ->user)->assertJsonPath('unread', 1)->assertJsonCount(1, 'pins')->assertJsonPath('online', 1)
            ->assertJsonPath('channel', 'public-chat.' . $this->jayapura->id);
        $this->assertSame(['Halo Papua'], $j->json('messages.*.text'));
        $m = $isi($this->ahmad->user)->assertJsonPath('unread', 2)->assertJsonCount(0, 'pins')->assertJsonPath('channel', 'public-chat');
        $this->assertSame(['Halo Makassar', 'Dari admin'], $m->json('messages.*.text'));

        // Batas 3 pengumuman dihitung per kantor, dan pesan kantor lain tidak dapat disentuh.
        foreach ([1, 2] as $i) {
            $kirim($this->mentorJ->user, "Info {$i}", ['pin_days' => 7])->assertCreated();
        }
        $kirim($this->mentorJ->user, 'Info 3', ['pin_days' => 7])->assertUnprocessable();
        $this->actingAs($this->rudy->user)->postJson("/public-chat/messages/{$pusat}/pin", ['days' => 7])->assertOk()->assertJsonCount(1, 'pins');
        $this->postJson("/public-chat/messages/{$papua}/pin", ['days' => 7])->assertNotFound();

        $this->actingAs($this->internJ->user)->get('/chat-publik')->assertOk()->assertSee('Kantor Jayapura');

        // Admin memoderasi semua ruang dan dapat menyaring per kantor; sinyalnya hanya ke ruang pesan itu.
        $this->actingAs($admin)->get('/admin/chat-publik')->assertSee('Halo Papua')->assertSee('Halo Makassar');
        $this->get("/admin/chat-publik?kantor={$this->jayapura->id}")->assertSee('Halo Papua')->assertDontSee('Halo Makassar');
        \Illuminate\Support\Facades\Event::fake([\App\Events\PublicChatEvent::class]);
        $this->post("/admin/chat-publik/messages/{$papua}/hide")->assertRedirect();
        \Illuminate\Support\Facades\Event::assertDispatched(\App\Events\PublicChatEvent::class,
            fn ($e) => $e->broadcastOn()->name === 'private-public-chat.' . $this->jayapura->id);
    }

    public function test_industri_memoderasi_chat_publik_kantornya_saja(): void
    {
        $pesan = fn (User $u, string $teks) => \App\Models\PublicChatMessage::create(['user_id' => $u->id, 'text' => $teks]);
        $papua = $pesan($this->internJ->user, 'Halo Papua');
        $pusat = $pesan($this->ahmad->user, 'Halo Makassar');
        $intern = $this->internJ->user;
        $url = '/industri/chat-publik';

        $this->actingAs($this->pengelola)->get('/industri/dashboard')->assertSee($url, false);
        $this->get($url)->assertOk()->assertSee('Halo Papua')->assertDontSee('Halo Makassar');
        $this->get("{$url}?kantor=" . Tenant::pusat()->id)->assertDontSee('Halo Makassar');

        $this->post("{$url}/messages/{$papua->id}/hide")->assertRedirect();
        $this->assertNotNull($papua->fresh()->hidden_at);
        $this->post("{$url}/messages/{$papua->id}/restore")->assertRedirect();
        $this->assertNull($papua->fresh()->hidden_at);
        $this->post("{$url}/users/{$intern->id}/mute", ['days' => 7])->assertRedirect();
        $this->assertTrue(\App\Models\PublicChatMember::for($intern)->isMuted());
        $this->get($url)->assertSee('Cabut bungkam');
        $this->post("{$url}/users/{$intern->id}/unmute")->assertRedirect();
        $this->assertFalse(\App\Models\PublicChatMember::for($intern)->isMuted());

        // Kantor lain tidak tersentuh.
        foreach (['hide', 'restore', 'unpin'] as $aksi) {
            $this->post("{$url}/messages/{$pusat->id}/{$aksi}")->assertNotFound();
        }
        $this->post("{$url}/users/{$this->ahmad->user_id}/mute", ['days' => 7])->assertNotFound();
        $this->post("{$url}/users/{$this->ahmad->user_id}/unmute")->assertNotFound();

        // Tindakan admin tidak dapat dibatalkan.
        $this->actingAs($this->admin)->post("/admin/chat-publik/messages/{$papua->id}/hide")->assertRedirect();
        $this->post("/admin/chat-publik/users/{$intern->id}/mute", ['days' => 0])->assertRedirect();
        $this->actingAs($this->pengelola)->post("{$url}/messages/{$papua->id}/restore")->assertForbidden();
        $this->post("{$url}/users/{$intern->id}/unmute")->assertForbidden();
        $this->post("{$url}/users/{$intern->id}/mute", ['days' => 1])->assertForbidden();
        $this->get($url)->assertOk()->assertDontSee('Cabut bungkam')->assertDontSee("messages/{$papua->id}/restore", false);

        foreach ([$intern, $this->mentorJ->user] as $u) {
            $this->assertNotSame(200, $this->actingAs($u)->get($url)->status());
        }
    }

    public function test_industri_ikut_mengobrol_di_ruang_kantornya(): void
    {
        \App\Models\PublicChatMessage::create(['user_id' => $this->ahmad->user_id, 'text' => 'Halo Makassar']);
        $this->actingAs($this->pengelola)->get('/industri/dashboard')
            ->assertSee(route('public-chat.index') . '"', false)->assertSee('window.PublicChatConfig', false);
        $this->get('/chat-publik')->assertOk()->assertSee('Kantor Jayapura');
        $this->postJson('/public-chat/messages', ['text' => 'Info: https://komdigi.go.id'])
            ->assertCreated()->assertJsonPath('message.role', 'industri');

        $isi = fn (User $u) => $this->actingAs($u)->getJson('/public-chat/messages')->assertOk()->json('messages.*.text');
        $this->assertSame(['Info: https://komdigi.go.id'], $isi($this->pengelola));
        $this->assertSame(['Info: https://komdigi.go.id'], $isi($this->internJ->user));
        $this->assertSame(['Halo Makassar'], $isi($this->ahmad->user));

        // Belum disetujui: tidak dapat masuk.
        [$baru] = $this->makeKantor('Kantor Baru', status: 'menunggu');
        $this->assertNotSame(200, $this->actingAs($baru)->get('/chat-publik')->status());
        $this->postJson('/public-chat/messages', ['text' => 'halo'])->assertForbidden();
    }

    public function test_channel_realtime_chat_publik_hanya_untuk_kantornya(): void
    {
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'k',
            'broadcasting.connections.reverb.secret' => 's', 'broadcasting.connections.reverb.app_id' => '1']);
        require base_path('routes/channels.php');
        $masuk = fn (User $u, string $ch) => $this->actingAs($u)
            ->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-' . $ch])->status();
        $papua = 'public-chat.' . $this->jayapura->id;

        $this->assertSame([200, 403], [$masuk($this->internJ->user, $papua), $masuk($this->internJ->user, 'public-chat')]);
        $this->assertSame([200, 403], [$masuk($this->pengelola, $papua), $masuk($this->pengelola, 'public-chat')]);
        $this->assertSame([403, 200], [$masuk($this->ahmad->user, $papua), $masuk($this->ahmad->user, 'public-chat')]);
    }

    // ── Sertifikat ──

    private function sertifikat(Intern $intern): Certificate
    {
        $c = Certificate::create(['intern_id' => $intern->id, 'certificate_number' => Certificate::nomorBaru(), 'issue_date' => now()->subDay()]);
        CertificateScore::create([
            'certificate_id' => $c->id, 'discipline_attendance' => 90, 'responsibility' => 90, 'teamwork_communication' => 90,
            'technical_skill' => 90, 'work_ethic' => 90, 'initiative_creativity' => 90, 'micro_skill' => 1,
        ]);

        return $c;
    }

    public function test_nomor_sertifikat_tidak_bentrok_antar_kantor(): void
    {
        $this->sertifikat($this->ahmad);

        $this->actingAs($this->mentorJ->user);
        $this->assertSame(0, Certificate::count());
        $this->assertStringEndsWith('-0002', $this->sertifikat($this->internJ)->certificate_number);
    }

    public function test_sertifikat_kantor_lain_wajib_memakai_berkas_sendiri(): void
    {
        Storage::fake('local');
        $c = $this->sertifikat($this->internJ);
        $url = "/intern/certificates/{$c->id}/print";

        $this->actingAs($this->internJ->user)->get($url)->assertRedirect()->assertSessionHas('error');

        // Panduan posisi teks bisa dibuka tanpa berkas, dan sah dipakai sebagai template uji.
        $panduan = $this->actingAs($this->pengelola)->get('/industri/sertifikat/panduan')->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF', $panduan);

        $template = UploadedFile::fake()->createWithContent('template.pdf', $panduan);
        $this->actingAs($this->pengelola)->put('/industri/sertifikat', ['jenis' => 'sendiri', 'template' => $template])->assertSessionHasErrors('ttd');
        $this->actingAs($this->pengelola)->put('/industri/sertifikat', [
            'jenis' => 'sendiri',
            'template' => UploadedFile::fake()->createWithContent('rusak.pdf', "%PDF-1.4\nrusak"),
            'ttd' => UploadedFile::fake()->image('ttd.jpg', 50, 50),
        ])->assertSessionHasErrors('template');
        $this->actingAs($this->pengelola)->put('/industri/sertifikat', [
            'jenis' => 'sendiri', 'template' => $template, 'ttd' => UploadedFile::fake()->image('ttd.jpg', 50, 50),
        ])->assertSessionHasNoErrors();

        $this->assertStringStartsWith("private/sertifikat/{$this->jayapura->id}/", $this->jayapura->fresh()->sertifikat_template);
        $this->actingAs($this->pengelola)->get('/industri/sertifikat')->assertOk();
        $this->actingAs($this->pengelola)->get('/industri/sertifikat/pratinjau')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $this->actingAs($this->internJ->user)->get($url)->assertOk()->getContent());

        // BBLSDM tetap memakai berkas bawaan.
        $this->actingAs($this->admin);
        $this->assertStringStartsWith('%PDF', app(CertificatePdfService::class)->render($this->sertifikat($this->ahmad)));
    }

    public function test_industri_hanya_melihat_sertifikat_peserta_kantornya(): void
    {
        Storage::fake('local');
        $milik = $this->sertifikat($this->internJ);
        $lain = $this->sertifikat($this->ahmad);

        $this->actingAs($this->pengelola)->get('/industri/dashboard')->assertSee('/industri/certificates"', false);
        $ids = $this->get('/industri/certificates')->assertOk()->assertSee('Lihat Nilai')->assertDontSee('Ubah Nilai')->assertDontSee('Isi Nilai')->viewData('interns')->pluck('id')->all();
        $this->assertContains($this->internJ->id, $ids);
        $this->assertNotContains($this->ahmad->id, $ids);

        $this->get("/industri/certificates/{$milik->id}")->assertOk()->assertDontSee('Lihat Sertifikat');
        $this->get("/industri/certificates/{$milik->id}/print")->assertRedirect()->assertSessionHas('error');
        $this->assertContains($this->get("/industri/certificates/{$lain->id}")->status(), [403, 404]);
        $this->assertContains($this->get("/industri/certificates/{$lain->id}/print")->status(), [403, 404]);

        // Tidak ada jalur untuk mengubah.
        $this->put("/industri/certificates/{$milik->id}")->assertStatus(405);
        $this->post('/industri/certificates')->assertStatus(405);

        $this->put('/industri/sertifikat', ['jenis' => 'bawaan', 'nama_ttd' => 'A', 'jabatan_ttd' => 'B', 'ttd' => UploadedFile::fake()->image('t.png', 50, 50)])->assertSessionHasNoErrors();
        $this->get("/industri/certificates/{$milik->id}")->assertOk()->assertSee('Lihat Sertifikat');
        $this->get("/industri/certificates/{$milik->id}/print")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_sertifikat_desain_bawaan_wajib_ttd_nama_dan_jabatan(): void
    {
        Storage::fake('local');
        $url = '/intern/certificates/' . $this->sertifikat($this->internJ)->id . '/print';
        $ttd = fn () => UploadedFile::fake()->image('ttd.png', 120, 50);
        $isi = ['jenis' => 'bawaan', 'nama_ttd' => 'Dr. Uji & Rekan', 'jabatan_ttd' => 'Kepala Kantor'];

        $this->actingAs($this->pengelola)->get('/industri/sertifikat')->assertOk()->assertSee('name="nama_ttd"', false);
        $this->put('/industri/sertifikat', $isi)->assertSessionHasErrors('ttd');
        $this->put('/industri/sertifikat', ['jenis' => 'bawaan', 'ttd' => $ttd()])->assertSessionHasErrors(['nama_ttd', 'jabatan_ttd']);
        $this->get('/industri/sertifikat/pratinjau')->assertRedirect();

        $this->actingAs($this->mentorJ->user)->get('/mentor/certificates')->assertOk()->assertViewHas('bisaCetak', false)->assertDontSee('Lihat Sertifikat');

        $this->actingAs($this->pengelola)->put('/industri/sertifikat', $isi + ['ttd' => $ttd()])->assertSessionHasNoErrors();
        $this->actingAs($this->mentorJ->user)->get('/mentor/certificates')->assertOk()->assertViewHas('bisaCetak', true)->assertSee('Lihat Sertifikat');
        $this->actingAs($this->pengelola);
        $this->assertTrue($this->jayapura->fresh()->sertifikatSiap());
        $this->get('/industri/sertifikat/pratinjau')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $this->actingAs($this->internJ->user)->get($url)->assertOk()->getContent());

        // Pindah ke desain sendiri tanpa PDF ditolak; ttd yang sudah ada tidak perlu diunggah ulang.
        $this->actingAs($this->pengelola)->put('/industri/sertifikat', ['jenis' => 'sendiri'])->assertSessionHasErrors('template')->assertSessionDoesntHaveErrors('ttd');
        $this->put('/industri/sertifikat', ['nama_ttd' => 'Nama Baru'] + $isi)->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru', $this->jayapura->fresh()->sertifikat_nama_ttd);
    }
}
