<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Intern;
use App\Models\Tenant;
use App\Services\AlfaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\WorkspaceScenario;
use Tests\TestCase;

/** Alfa dicatat saat aplikasi dibuka, tanpa cron schedule:run. */
class AlfaOtomatisTest extends TestCase
{
    use RefreshDatabase, WorkspaceScenario;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->setUpScenario();
        config(['attendance.alfa_saat_dibuka' => true]);
        Cache::flush();
        DB::table('interns')->update(['created_at' => '2026-11-01 08:00:00', 'start_date' => '2026-11-01', 'end_date' => '2027-06-30']);
        DB::table('tenants')->update(['alfa_sampai' => '2026-12-20']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buka(string $waktu, string $url = '/login'): \Illuminate\Testing\TestResponse
    {
        Carbon::setTestNow(Carbon::parse($waktu, 'Asia/Makassar'));

        return $this->get($url);
    }

    private function alfa(Intern $intern): array
    {
        return DB::table('attendances')->where('intern_id', $intern->id)->where('status', 'alfa')->orderBy('date')->pluck('date')->all();
    }

    public function test_membuka_aplikasi_setelah_jam_absensi_mencatat_alfa_sekali(): void
    {
        Attendance::create(['intern_id' => $this->siti->id, 'date' => '2026-12-21', 'status' => 'sakit', 'note' => 'Demam']);

        $this->buka('2026-12-21 12:04:00');
        $this->assertSame([], $this->alfa($this->ahmad));

        $this->actingAs($this->ahmad->user);
        $this->buka('2026-12-21 12:05:00', route('intern.dashboard'))->assertOk()
            ->assertSee('Tidak bisa absen, sudah lewat jam absensi')->assertSee('Hari ini Anda tercatat Tidak Hadir.')
            ->assertDontSee('Belum Check Out');
        $this->buka('2026-12-21 15:00:00');
        $this->artisan('attendance:mark-alfa')->assertSuccessful();

        $this->assertSame(['2026-12-21'], $this->alfa($this->ahmad));
        $this->assertSame([], $this->alfa($this->siti));
        $this->assertSame($this->ahmad->tenant_id, (int) DB::table('attendances')->where('intern_id', $this->ahmad->id)->value('tenant_id'));
    }

    public function test_hari_terlewat_disusulkan_kecuali_libur_dan_sebelum_akun_dibuat(): void
    {
        DB::table('interns')->where('id', $this->budi->id)->update(['created_at' => '2026-12-23 08:00:00']);

        // 24 dan 25 Desember libur, 26-27 akhir pekan, dan 28 pukul 09:00 absensi masih buka.
        $this->buka('2026-12-28 09:00:00');

        $this->assertSame(['2026-12-21', '2026-12-22', '2026-12-23'], $this->alfa($this->ahmad));
        $this->assertSame(['2026-12-23'], $this->alfa($this->budi));
    }

    public function test_susulan_paling_jauh_tujuh_hari(): void
    {
        DB::table('tenants')->update(['alfa_sampai' => '2026-11-01']);
        $this->buka('2026-12-18 13:00:00');

        $this->assertSame('2026-12-11', $this->alfa($this->ahmad)[0]);
        $this->assertCount(6, $this->alfa($this->ahmad));
    }

    public function test_kantor_dihitung_menurut_zonanya_dan_yang_nonaktif_tidak_disusulkan(): void
    {
        [, , $papua] = $this->makeKantor('Kantor Papua');
        [, , $mati] = $this->makeKantor('Kantor Mati');
        DB::table('tenants')->where('id', $papua->id)->update(['zona_waktu' => 'Asia/Jayapura']);
        DB::table('tenants')->update(['alfa_sampai' => '2026-12-20']);
        $this->kantorUji = $papua;
        $internPapua = $this->makeIntern('Intern Papua');
        $this->kantorUji = $mati;
        $internMati = $this->makeIntern('Intern Mati');
        $this->kantorUji = null;
        Tenant::whereKey($mati->id)->update(['is_active' => false]);

        // 11:30 WITA = 12:30 WIT. Yang membuka peserta BBLSDM, tetapi kantor lain tetap ikut diproses.
        $this->actingAs($this->ahmad->user);
        $this->buka('2026-12-21 11:30:00', route('intern.dashboard'))->assertOk();
        $this->assertSame(['2026-12-21'], $this->alfa($internPapua));
        $this->assertSame([], $this->alfa($this->ahmad));

        $this->buka('2026-12-21 13:00:00');
        $this->assertSame(['2026-12-21'], $this->alfa($this->ahmad));

        // Aktif lagi keesokan harinya: hari saat nonaktif tidak dihitung alfa.
        Tenant::whereKey($mati->id)->update(['is_active' => true]);
        $this->buka('2026-12-22 13:00:00');
        $this->assertSame(['2026-12-22'], $this->alfa($internMati));
    }

    public function test_jam_check_in_mengikuti_config_di_web_api_dan_alfa(): void
    {
        config(['attendance.checkin_mulai' => '07:30', 'attendance.checkin_selesai' => '09:00']);

        Carbon::setTestNow(Carbon::parse('2026-12-21 07:45:00', 'Asia/Makassar'));
        $this->assertSame('buka', Attendance::statusCheckIn());

        // 09:03 masih di dalam jam bawaan (08:00 - 12:00), tetapi sudah lewat menurut config.
        Carbon::setTestNow(Carbon::parse('2026-12-21 09:03:00', 'Asia/Makassar'));
        $this->assertSame('tutup', Attendance::statusCheckIn());
        $this->actingAs($this->ahmad->user, 'sanctum')
            ->postJson('/api/attendance/check-in', ['status' => 'hadir', 'photo_data' => 'x'])
            ->assertStatus(400)
            ->assertJsonPath('message', 'Absensi hanya antara 07:30 - 09:00');

        $this->buka('2026-12-21 09:30:00');
        $this->assertSame(['2026-12-21'], $this->alfa($this->ahmad));
    }

    public function test_kegagalan_tidak_mengganggu_halaman(): void
    {
        $this->mock(AlfaService::class)->shouldReceive('catatBilaPerlu')->once()->andThrow(new \RuntimeException('gagal'));

        $this->buka('2026-12-21 13:00:00')->assertOk();
    }
}
