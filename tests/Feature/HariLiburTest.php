<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\HariLibur;
use App\Models\Industri;
use App\Models\Institusi;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\PengajuanDetail;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\WorkspaceScenario;
use Tests\TestCase;

/** Hari libur (termasuk cuti bersama) tidak perlu absensi dan diberi penanda. */
class HariLiburTest extends TestCase
{
    use RefreshDatabase, WorkspaceScenario;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->setUpScenario();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function padaTanggal(string $waktu): void
    {
        Carbon::setTestNow(Carbon::parse($waktu, 'Asia/Makassar'));
    }

    public function test_kamis_cuti_bersama_diberi_penanda_dan_absensi_ditutup(): void
    {
        $this->padaTanggal('2026-12-24 09:00:00');
        $this->actingAs($this->ahmad->user);

        $this->get(route('intern.dashboard'))->assertOk()
            ->assertSee('Hari ini libur: Cuti Bersama Natal')
            ->assertDontSee('Anda belum melakukan absensi hari ini');
        $this->get(route('intern.attendance.index'))->assertOk()
            ->assertSee('Hari ini libur: Cuti Bersama Natal')
            ->assertDontSee('Belum melakukan absensi hari ini')
            ->assertDontSee(route('intern.attendance.create'));
        $this->get(route('intern.attendance.create'))->assertRedirect(route('intern.attendance.index'));

        $this->post(route('intern.attendance.store'), ['status' => 'sakit', 'note' => 'x'])->assertSessionHasErrors('error');
        $this->assertSame(0, Attendance::count());
    }

    public function test_dashboard_memberi_keterangan_jam_sebelum_check_out_dibuka(): void
    {
        $this->padaTanggal('2026-12-28 15:59:00');
        Attendance::create(['intern_id' => $this->ahmad->id, 'date' => '2026-12-28', 'status' => 'hadir', 'check_in' => now()]);
        $this->actingAs($this->ahmad->user);

        $this->get(route('intern.dashboard'))->assertOk()
            ->assertSee('Check out bisa dilakukan mulai pukul 16:00 WITA.')
            ->assertSee('data-sisa-detik="60"', false)
            ->assertSee('id="checkoutIsian" class="space-y-4"  hidden', false);

        $this->padaTanggal('2026-12-28 16:00:00');
        $this->get(route('intern.dashboard'))->assertOk()
            ->assertDontSee('Check out bisa dilakukan mulai pukul')
            ->assertDontSee('id="checkoutIsian" class="space-y-4"  hidden', false)
            ->assertSee('Kirim Absensi Keluar');
    }

    public function test_tombol_absensi_hanya_tampil_pada_jam_absensi_masuk(): void
    {
        $this->actingAs($this->ahmad->user);
        $formAbsensi = route('intern.attendance.create');

        foreach (['08:00', '12:00'] as $jam) {
            $this->padaTanggal("2026-12-28 {$jam}:00");
            $this->get(route('intern.dashboard'))->assertOk()->assertSee($formAbsensi);
            $this->get(route('intern.attendance.index'))->assertOk()->assertSee($formAbsensi);
        }

        foreach (['07:59' => 'Absensi masuk belum dibuka', '12:01' => 'Tidak bisa absen, sudah lewat jam absensi'] as $jam => $keterangan) {
            $this->padaTanggal("2026-12-28 {$jam}:00");
            $this->get(route('intern.dashboard'))->assertOk()
                ->assertSee($keterangan)->assertSee('08:00 - 12:00 WITA')->assertDontSee($formAbsensi);
            $this->get(route('intern.attendance.index'))->assertOk()
                ->assertSee('Absensi masuk pukul 08:00 - 12:00 WITA')->assertDontSee($formAbsensi);
            $this->get($formAbsensi)->assertRedirect(route('intern.attendance.index'));
        }
    }

    public function test_alfa_tidak_ditandai_saat_cuti_bersama(): void
    {
        $this->padaTanggal('2026-12-24 12:05:00');
        $this->artisan('attendance:mark-alfa', ['--zona' => 'Asia/Makassar'])->assertSuccessful();

        $this->assertSame(0, Attendance::count());
    }

    public function test_mentor_melihat_penanda_libur(): void
    {
        $this->padaTanggal('2026-12-24 13:00:00');
        $this->actingAs($this->rudy->user)->get(route('mentor.attendance.index'))->assertOk()
            ->assertSee('Hari ini libur: Cuti Bersama Natal');
    }

    public function test_hari_kerja_tidak_diberi_penanda(): void
    {
        $this->padaTanggal('2026-12-23 09:00:00');
        $this->actingAs($this->ahmad->user);

        $this->get(route('intern.dashboard'))->assertOk()
            ->assertSee('Anda belum melakukan absensi hari ini')->assertDontSee('Hari ini libur');
        $this->get(route('intern.attendance.index'))->assertOk()
            ->assertSee('Belum melakukan absensi hari ini')->assertDontSee('Hari ini libur');
    }

    public function test_api_mobile_mengirim_status_libur(): void
    {
        $this->padaTanggal('2026-12-24 09:00:00');
        $this->actingAs($this->ahmad->user, 'sanctum')->getJson('/api/attendance/today')->assertOk()
            ->assertJsonPath('is_holiday', true)->assertJsonPath('holiday_name', 'Cuti Bersama Natal');
    }

    // ── Pengaturan per kantor ──

    private function tandaiLibur(User $pengelola, string $tanggal, string $keterangan = 'Acara kantor')
    {
        auth()->forgetGuards();

        return $this->actingAs($pengelola)->post(route('industri.hari-libur.store'), compact('tanggal', 'keterangan'));
    }

    public function test_libur_satu_kantor_tidak_berlaku_di_kantor_lain(): void
    {
        [$a, , $kantorA] = $this->makeKantor('Kantor A');
        [$b, , $kantorB] = $this->makeKantor('Kantor B');
        $this->kantorUji = $kantorA;
        $internA = $this->makeIntern('Intern A');
        $this->kantorUji = $kantorB;
        $internB = $this->makeIntern('Intern B');
        $this->kantorUji = null;

        $this->padaTanggal('2026-12-23 09:00:00');
        $this->tandaiLibur($a, '2026-12-23')->assertSessionHasNoErrors();

        $this->actingAs($internA->user)->get(route('intern.dashboard'))->assertSee('Hari ini libur: Acara kantor');
        auth()->forgetGuards();
        $this->actingAs($internB->user)->get(route('intern.dashboard'))->assertDontSee('Hari ini libur');
        auth()->forgetGuards();
        $this->actingAs($b)->get(route('industri.hari-libur.index'))->assertOk()->assertDontSee('Acara kantor');

        // Kantor B tidak bisa menghapus libur kantor A.
        $this->delete(route('industri.hari-libur.destroy', '2026-12-23'))->assertNotFound();
        $this->assertSame(1, HariLibur::withoutGlobalScopes()->count());

        auth()->forgetGuards();
        $this->padaTanggal('2026-12-23 12:05:00');
        $this->artisan('attendance:mark-alfa')->assertSuccessful();
        $alfa = Attendance::withoutGlobalScopes()->pluck('intern_id');
        $this->assertFalse($alfa->contains($internA->id));
        $this->assertTrue($alfa->contains($internB->id));
        $this->assertTrue($alfa->contains($this->ahmad->id));
    }

    public function test_kantor_bisa_tetap_masuk_saat_cuti_bersama_lalu_libur_lagi(): void
    {
        [$a, , $kantorA] = $this->makeKantor('Kantor A');
        $this->kantorUji = $kantorA;
        $internA = $this->makeIntern('Intern A');
        $this->kantorUji = null;
        $this->padaTanggal('2026-12-24 12:05:00');

        $this->actingAs($a)->put(route('industri.hari-libur.masuk', '2026-12-24'))->assertSessionHas('success');
        $this->get(route('industri.hari-libur.index'))->assertOk()->assertSee('Tetap masuk');
        auth()->forgetGuards();
        $this->artisan('attendance:mark-alfa')->assertSuccessful();
        // BBLSDM tetap libur, jadi hanya peserta kantor A yang alfa.
        $this->assertSame([$internA->id], Attendance::withoutGlobalScopes()->pluck('intern_id')->all());

        $this->actingAs($a)->delete(route('industri.hari-libur.destroy', '2026-12-24'))->assertSessionHas('success');
        $this->assertSame(0, Attendance::withoutGlobalScopes()->count());

        // Hanya libur resmi yang bisa dijadikan "tetap masuk".
        $this->put(route('industri.hari-libur.masuk', '2026-12-23'))->assertNotFound();
        $this->put(route('industri.hari-libur.masuk', 'ngawur'))->assertNotFound();
    }

    public function test_menandai_libur_hanya_menghapus_alfa_kantor_itu_di_tanggal_itu(): void
    {
        [$a, , $kantorA] = $this->makeKantor('Kantor A');
        $this->kantorUji = $kantorA;
        [$satu, $dua] = [$this->makeIntern('Satu'), $this->makeIntern('Dua')];
        $this->kantorUji = null;
        $this->padaTanggal('2026-12-23 15:00:00');

        $hapus = Attendance::create(['intern_id' => $satu->id, 'date' => '2026-12-22', 'status' => 'alfa']);
        $tetap = [
            Attendance::create(['intern_id' => $dua->id, 'date' => '2026-12-22', 'status' => 'hadir', 'check_in' => '08:00:00'])->id,
            Attendance::create(['intern_id' => $satu->id, 'date' => '2026-12-21', 'status' => 'alfa'])->id,
            Attendance::create(['intern_id' => $this->ahmad->id, 'date' => '2026-12-22', 'status' => 'alfa'])->id,
        ];

        $this->tandaiLibur($a, '2026-12-22')->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing($tetap, Attendance::withoutGlobalScopes()->pluck('id')->all());
        $this->assertNotContains($hapus->id, $tetap);
    }

    public function test_tanggal_yang_sudah_libur_ditolak(): void
    {
        [$a] = $this->makeKantor('Kantor A');
        $this->padaTanggal('2026-12-23 09:00:00');

        $this->tandaiLibur($a, '2026-12-26')->assertSessionHasErrors('tanggal'); // Sabtu
        $this->tandaiLibur($a, '2026-12-25')->assertSessionHasErrors('tanggal'); // Natal
        $this->tandaiLibur($a, '2026-13-99')->assertSessionHasErrors('tanggal');
        $this->tandaiLibur($a, '2026-12-22', '')->assertSessionHasErrors('keterangan');
        $this->assertSame(0, HariLibur::withoutGlobalScopes()->count());
    }

    public function test_admin_mengatur_libur_bblsdm_dan_perlu_izin(): void
    {
        $this->padaTanggal('2026-12-23 09:00:00');
        $data = ['tanggal' => '2026-12-23', 'keterangan' => 'Libur BBLSDM'];
        Permission::findOrCreate('manage_attendance', 'web');

        $this->actingAs($this->admin)->post(route('admin.hari-libur.store'), $data)->assertForbidden();
        $this->admin->givePermissionTo('manage_attendance');
        $this->post(route('admin.hari-libur.store'), $data)->assertSessionHasNoErrors();
        $this->get(route('admin.hari-libur.index'))->assertOk()->assertSee('Libur BBLSDM');
        $this->assertSame(Tenant::pusat()->id, HariLibur::withoutGlobalScopes()->sole()->tenant_id);

        auth()->forgetGuards();
        $this->actingAs($this->ahmad->user)->get(route('intern.dashboard'))->assertSee('Hari ini libur: Libur BBLSDM');
        $this->get(route('industri.hari-libur.index'))->assertStatus(403);
    }

    /** Akun kampus mengenali pesertanya lewat email di pengajuan. */
    private function daftarkanKampus(User $kampus, array $interns): void
    {
        $institusi = Institusi::create([
            'user_id' => $kampus->id, 'nama_institusi' => 'Kampus Uji', 'jenis_institusi' => 'kampus',
            'nomor_identitas' => '091001', 'no_hp' => '0812345678', 'is_active' => true,
        ]);
        $institusi->forceFill(['status' => 'disetujui'])->save();
        $lowongan = Lowongan::create([
            'industri_id' => Industri::withoutGlobalScopes()->firstOrFail()->id, 'judul_lowongan' => 'Magang',
            'posisi_magang' => 'Backend', 'divisi' => 'TI', 'deskripsi_pekerjaan' => 'x', 'requirements' => 'x',
            'fasilitas' => 'x', 'kuota_peserta' => 2, 'status' => 'dibuka', 'status_verifikasi' => 'disetujui',
        ]);
        $pengajuan = Pengajuan::create([
            'institusi_id' => $institusi->id, 'lowongan_id' => $lowongan->id, 'surat_path' => 'uji.pdf', 'status' => 'pending',
        ]);
        foreach ($interns as $intern) {
            PengajuanDetail::create(['pengajuan_id' => $pengajuan->id, 'nama' => $intern->user->name, 'email' => $intern->user->email]);
        }
    }

    public function test_kampus_melihat_libur_menurut_kantor_pesertanya(): void
    {
        [$a, , $kantorA] = $this->makeKantor('Kantor A');
        $this->kantorUji = $kantorA;
        $internA = $this->makeIntern('Mahasiswa Kantor A');
        $this->kantorUji = null;

        $kampus = $this->makeUser('institusi', 'Kampus Uji');
        $this->daftarkanKampus($kampus, [$internA, $this->ahmad]);
        $this->padaTanggal('2026-12-23 09:00:00');
        $this->tandaiLibur($a, '2026-12-23')->assertSessionHasNoErrors();

        auth()->forgetGuards();
        $r = $this->actingAs($kampus->fresh())->get(route('institusi.attendance.index'))->assertOk()
            ->assertSee('Kantor A: Acara kantor');
        $this->assertSame([$this->ahmad->id], $r->viewData('todayAbsentInterns')->pluck('id')->values()->all());
    }

    public function test_hari_ini_di_absensi_kampus_mengikuti_zona_waktu_kantor_peserta(): void
    {
        [, , $papua] = $this->makeKantor('Kantor Papua');
        $papua->update(['zona_waktu' => 'Asia/Jayapura']);
        $this->kantorUji = $papua;
        $timur = $this->makeIntern('Mahasiswa Papua');
        $this->kantorUji = null;

        $kampus = $this->makeUser('institusi', 'Kampus Uji');
        $this->daftarkanKampus($kampus, [$timur, $this->ahmad]);
        foreach ([$timur, $this->ahmad] as $intern) {
            \App\Models\Attendance::create(['intern_id' => $intern->id, 'date' => '2026-12-22', 'status' => 'hadir']);
        }

        // 23.30 WITA tanggal 22 = 00.30 WIT tanggal 23: hanya peserta Papua yang belum absen "hari ini".
        $this->padaTanggal('2026-12-22 23:30:00');
        $r = $this->actingAs($kampus->fresh())->get(route('institusi.attendance.index'))->assertOk()->assertSee('23/12/26');
        $this->assertSame([$timur->id], $r->viewData('todayAbsentInterns')->pluck('id')->values()->all());
        $this->assertSame([$this->ahmad->id], $r->viewData('attendances')->pluck('intern_id')->all());
    }

    public function test_belum_absen_baru_disebut_tidak_hadir_setelah_jam_absensi_tutup(): void
    {
        [$industri, , $papua] = $this->makeKantor('Kantor Papua');
        $papua->update(['zona_waktu' => 'Asia/Jayapura']);
        $this->kantorUji = $papua;
        $timur = $this->makeIntern('Mahasiswa Papua');
        $this->kantorUji = null;
        $kampus = $this->makeUser('institusi', 'Kampus Uji');
        $this->daftarkanKampus($kampus, [$timur, $this->ahmad]);

        $jumlah = function (User $user, string $rute, array $filter = []): array {
            auth()->forgetGuards();
            $html = $this->actingAs($user->fresh())->get(route($rute, $filter))->assertOk()->getContent();

            return [
                preg_match_all('/bg-amber-100 text-amber-800">\s*Belum Absen/', $html),
                preg_match_all('/bg-red-100 text-red-800">\s*Tidak Hadir/', $html),
            ];
        };

        Permission::findOrCreate('view_attendance', 'web');
        $this->admin->givePermissionTo('view_attendance');

        // 09.00 WITA = 10.00 WIT: semua kantor masih buka.
        $this->padaTanggal('2026-12-23 09:00:00');
        $this->assertSame([2, 0], $jumlah($kampus, 'institusi.attendance.index'));
        $this->assertSame([1, 0], $jumlah($industri, 'industri.attendance.index'));
        $this->assertSame([1, 0], $jumlah($this->ahmad->user, 'intern.attendance.index'));
        [$belum, $tidakHadir] = $jumlah($this->admin, 'admin.attendance.index');
        $this->assertGreaterThan(0, $belum);
        $this->assertSame(0, $tidakHadir);
        $this->assertSame([0, 0], $jumlah($this->admin, 'admin.attendance.index', ['status' => 'alfa']));

        foreach (['hadir', 'alfa'] as $status) {
            $this->assertSame([0, 0], $jumlah($kampus, 'institusi.attendance.index', ['status' => $status]));
            $this->assertSame([0, 0], $jumlah($industri, 'industri.attendance.index', ['status' => $status]));
        }

        // 11.30 WITA = 12.30 WIT: hanya kantor Papua yang sudah tutup.
        $this->padaTanggal('2026-12-23 11:30:00');
        $this->assertSame([1, 1], $jumlah($kampus, 'institusi.attendance.index'));
        $this->assertSame([0, 1], $jumlah($industri, 'industri.attendance.index'));
        $this->assertSame([0, 1], $jumlah($kampus, 'institusi.attendance.index', ['status' => 'alfa']));
        $this->assertSame([0, 1], $jumlah($industri, 'industri.attendance.index', ['status' => 'alfa']));
        $this->assertSame([0, 0], $jumlah($kampus, 'institusi.attendance.index', ['status' => 'hadir']));

        // 13.00 WITA: semua sudah tutup.
        $this->padaTanggal('2026-12-23 13:00:00');
        $this->assertSame([0, 2], $jumlah($kampus, 'institusi.attendance.index'));
        $this->assertSame([0, 1], $jumlah($this->ahmad->user, 'intern.attendance.index'));
        $this->assertSame([0, $belum], $jumlah($this->admin, 'admin.attendance.index'));
        $this->assertSame([0, $belum], $jumlah($this->admin, 'admin.attendance.index', ['status' => 'alfa']));
    }

    public function test_dashboard_dan_mentor_membedakan_belum_absen_dan_tidak_hadir(): void
    {
        [$industri, , $kantor] = $this->makeKantor('Kantor Uji Dasbor');
        $this->kantorUji = $kantor;
        $peserta = $this->makeIntern('Peserta Dasbor');
        $this->kantorUji = null;
        $this->daftarkanKampus($this->makeUser('institusi', 'Kampus Uji'), [$peserta]);
        Permission::findOrCreate('view_attendance', 'web');
        $this->admin->givePermissionTo('view_attendance');

        $halaman = [
            [$this->admin, 'admin.dashboard', '#fef3c7;color:#92400e;', '#fee2e2;color:#b91c1c;'],
            [$this->ahmad->mentor->user, 'mentor.dashboard', 's-badge tone-amber', 's-badge tone-rose'],
            [$this->ahmad->mentor->user, 'mentor.attendance.index', 'badge-belum', 'badge-absent'],
            [$industri, 'industri.dashboard', 's-badge tone-amber', 's-badge tone-rose'],
        ];
        $cek = function (string $jam, bool $tutup) use ($halaman): void {
            $this->padaTanggal("2026-12-23 {$jam}");
            foreach ($halaman as [$user, $rute, $kuning, $merah]) {
                auth()->forgetGuards();
                $html = $this->actingAs($user->fresh())->get(route($rute))->assertOk()->getContent();
                $label = fn (string $gaya, string $teks) => preg_match('/' . preg_quote($gaya, '/') . '">\s*(<i [^>]*><\/i>)?\s*' . $teks . '/', $html);
                $this->assertSame($tutup ? 0 : 1, $label($kuning, 'Belum Absen'), "{$rute} {$jam}");
                $this->assertSame($tutup ? 1 : 0, $label($merah, 'Tidak Hadir'), "{$rute} {$jam}");
            }
        };
        $cek('09:00:00', false);
        $cek('13:00:00', true);
    }

    public function test_daftar_resmi_memakai_format_tanggal_yang_benar(): void
    {
        foreach (config('hari_libur') as $tahun => $daftar) {
            foreach (array_keys($daftar) as $tanggal) {
                $this->assertSame($tanggal, Carbon::parse($tanggal)->toDateString());
                $this->assertStringStartsWith("{$tahun}-", $tanggal);
            }
        }
    }
}
