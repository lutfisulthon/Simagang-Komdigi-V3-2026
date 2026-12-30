<?php

namespace Tests\Feature;

use App\Http\Middleware\Authenticate;
use App\Models\Institusi;
use App\Models\Pengajuan;
use App\Models\PengajuanDetail;
use App\Models\Persetujuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\WorkspaceFixtures;
use Tests\TestCase;

/** Persetujuan penggunaan data dan NDA sebelum memakai menu, dan izin data peserta di form pengajuan. */
class PersetujuanTest extends TestCase
{
    use RefreshDatabase, WorkspaceFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        config(['persetujuan.wajib' => true]);
    }

    private function kampus(string $status = 'disetujui'): User
    {
        $user = $this->makeUser('institusi', 'Kampus Uji');
        Institusi::create(['user_id' => $user->id, 'nama_institusi' => 'Kampus Uji', 'jenis_institusi' => 'kampus', 'nomor_identitas' => '091001', 'no_hp' => '0812', 'is_active' => true])
            ->forceFill(['status' => $status])->save();

        return $user;
    }

    public function test_peserta_terkunci_sampai_menyetujui_keduanya(): void
    {
        $user = $this->makeIntern('Peserta Uji')->user;
        $this->actingAs($user);

        foreach (['/intern/dashboard', '/intern/attendance', '/workspace', '/download/apa-saja.pdf'] as $url) {
            $this->get($url)->assertRedirect(route('persetujuan.show'));
        }
        $this->getJson('/notifications')->assertForbidden()->assertJson(['message' => Persetujuan::PESAN]);
        $this->get('/persetujuan')->assertOk()->assertSee('name="data"', false)->assertSee('name="nda"', false);

        // Satu centang saja tidak cukup, dan tidak menyimpan apa pun.
        $this->post('/persetujuan', ['data' => '1'])->assertSessionHasErrors('nda')->assertSessionDoesntHaveErrors('data');
        $this->post('/persetujuan', ['nda' => '1'])->assertSessionHasErrors('data');
        $this->assertSame(0, Persetujuan::count());

        $this->post('/persetujuan', ['data' => '1', 'nda' => '1'])->assertRedirect(route('intern.dashboard'));
        $this->get('/intern/dashboard')->assertOk();
        $this->get('/persetujuan')->assertRedirect(route('intern.dashboard'));

        $bukti = Persetujuan::where('user_id', $user->id)->get()->keyBy('jenis');
        $this->assertEqualsCanonicalizing(['data', 'nda'], $bukti->keys()->all());
        $this->assertSame(config('persetujuan.versi'), $bukti['nda']->versi);
        $this->assertNotNull($bukti['nda']->disetujui_at);
        $this->assertStringContainsString(config('persetujuan.dokumen.intern.nda.poin.0'), $bukti['nda']->teks);
    }

    public function test_versi_baru_diminta_ulang_dan_bukti_lama_tetap_ada(): void
    {
        $user = $this->makeIntern('Peserta Uji')->user;
        Persetujuan::catat($user, Persetujuan::kurang($user));
        $this->assertSame([], Persetujuan::kurang($user));

        config(['persetujuan.versi' => 'resmi-1']);
        $this->actingAs($user)->get('/intern/dashboard')->assertRedirect(route('persetujuan.show'));
        $this->post('/persetujuan', ['data' => '1', 'nda' => '1']);
        $this->assertSame(4, Persetujuan::where('user_id', $user->id)->count());
    }

    public function test_industri_dan_kampus_diminta_setelah_akunnya_aktif(): void
    {
        [$industriDraf] = $this->makeKantor('Kantor Draf', status: 'draf');
        [$industri] = $this->makeKantor('Kantor Aktif');

        $this->actingAs($industriDraf)->get('/industri/dashboard')->assertOk();
        $this->actingAs($this->kampus('draf'))->get('/institusi/dashboard')->assertOk();

        foreach ([[$industri, 'industri'], [$this->kampus(), 'institusi']] as [$user, $role]) {
            $this->actingAs($user);
            $this->get("/{$role}/dashboard")->assertRedirect(route('persetujuan.show'));
            $this->get("/{$role}/lowongan")->assertRedirect(route('persetujuan.show'));
            $this->get('/persetujuan')->assertOk()->assertSee(config("persetujuan.dokumen.{$role}.nda.pernyataan"));
            $this->post('/persetujuan', ['data' => '1', 'nda' => '1'])->assertRedirect(route("{$role}.dashboard"));
            $this->get("/{$role}/lowongan")->assertOk();
        }
    }

    public function test_admin_dan_mentor_tidak_diminta_dan_keluar_selalu_bisa(): void
    {
        $this->actingAs($this->makeAdmin())->get('/admin/dashboard')->assertOk();
        $this->actingAs($this->makeMentor('Mentor Uji')->user)->get('/mentor/dashboard')->assertOk();

        $this->actingAs($this->makeIntern('Peserta Uji')->user)->post('/logout');
        $this->assertGuest();
    }

    public function test_aplikasi_mobile_diarahkan_menyetujui_lewat_browser(): void
    {
        $user = $this->makeIntern('Peserta Uji')->user;
        $masuk = ['email' => $user->email, 'password' => 'password'];

        $this->postJson('/api/login', $masuk)->assertForbidden()->assertJson(['message' => Authenticate::PESAN_PERSETUJUAN_MOBILE]);

        $token = ['Authorization' => 'Bearer ' . $user->createToken('lama')->plainTextToken];
        $this->getJson('/api/dashboard', $token)->assertUnauthorized()->assertJson(['message' => Authenticate::PESAN_PERSETUJUAN_MOBILE]);

        Persetujuan::catat($user, Persetujuan::kurang($user));
        $this->postJson('/api/login', $masuk)->assertOk();
        $this->getJson('/api/dashboard', $token)->assertOk();
    }

    public function test_pengajuan_kampus_wajib_centang_izin_data_peserta(): void
    {
        $user = $this->kampus();
        Persetujuan::catat($user, Persetujuan::kurang($user));
        $this->actingAs($user);
        $isi = fn () => [
            'surat_magang' => UploadedFile::fake()->create('surat.pdf', 5, 'application/pdf'),
            'start_date' => '2027-01-04', 'end_date' => '2027-03-21', 'keperluan' => 'Magang', 'no_surat' => '1/UJI/2026', 'tujuan_surat' => 'Pimpinan',
            'name' => ['Ani'], 'email' => ['ani@test.local'], 'jurusan' => ['TI'], 'jenis_kelamin' => ['P'], 'no_telp' => ['0812'],
        ];

        $this->post('/institusi/pengajuan', $isi())->assertSessionHasErrors('izin_data');
        $this->assertSame(0, Pengajuan::count());

        $this->post('/institusi/pengajuan', $isi() + ['izin_data' => '1'])->assertRedirect(route('institusi.pengajuan.index'))->assertSessionHasNoErrors();
        $pengajuan = Pengajuan::firstOrFail();
        @unlink(storage_path('app/private/' . $pengajuan->surat_path));
        $this->assertNotNull($pengajuan->izin_data_at);
        $this->assertSame(config('persetujuan.versi'), $pengajuan->izin_data_versi);

        // Revisi bisa mengganti daftar peserta, jadi izinnya dinyatakan lagi.
        $pengajuan->update(['status' => 'revised', 'izin_data_at' => null]);
        $this->get("/institusi/pengajuan/{$pengajuan->id}/edit")->assertOk()->assertSee('name="izin_data"', false);
        $ubah = array_diff_key($isi(), ['surat_magang' => 1]);
        $this->put("/institusi/pengajuan/{$pengajuan->id}", $ubah)->assertSessionHasErrors('izin_data');
        $this->assertSame(1, PengajuanDetail::where('pengajuan_id', $pengajuan->id)->count());
        $this->put("/institusi/pengajuan/{$pengajuan->id}", $ubah + ['izin_data' => '1'])->assertSessionHasNoErrors();
        $this->assertNotNull($pengajuan->fresh()->izin_data_at);
    }
}
