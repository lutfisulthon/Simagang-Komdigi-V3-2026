<?php

namespace Tests\Feature;

use App\Models\Industri;
use App\Models\Institusi;
use App\Models\Intern;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\PengajuanDetail;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\WorkspaceFixtures;
use Tests\TestCase;

/**
 * Menghapus lowongan atau mitra tidak boleh lagi ikut menghapus pengajuan magang
 * (dulu FK CASCADE), dan peserta magang yang pengajuannya terlanjur hilang tetap tampil di admin.
 */
class PengajuanDeletionSafetyTest extends TestCase
{
    use RefreshDatabase, WorkspaceFixtures;

    private User $admin;
    private User $industriUser;
    private Industri $industri;
    private Institusi $institusi;
    private Lowongan $lowongan;
    private Pengajuan $pengajuan;

    protected function setUp(): void
    {
        parent::setUp();

        // Halaman admin dijaga middleware permission (Spatie): beri admin peran admin_full beserta izinnya.
        $this->seed(RoleAndPermissionSeeder::class);
        $this->admin = $this->makeAdmin('Admin Uji');
        $this->admin->assignRole('admin_full');

        // Lowongan milik BBLSDM Komdigi supaya pesertanya termasuk daftar peserta admin.
        $this->industriUser = $this->makeUser('industri', 'BBLSDM Komdigi Makassar');
        $this->industri = Industri::create([
            'user_id' => $this->industriUser->id,
            'nama_industri' => 'BBLSDM Komdigi Makassar',
            'bidang_industri' => 'Pemerintahan',
            'alamat_industri' => 'Jl. Uji No. 1',
            'kota_kabupaten' => 'Makassar',
            'email_industri' => 'komdigi@industri.test',
            'nomor_telepon_industri' => '0411123456',
            'status' => 'disetujui',
            'is_active' => true,
        ]);

        // Kantor BBLSDM: halaman operasional admin hanya menampilkan data tenant pusat.
        $pusat = \App\Models\Tenant::pusat();
        $pusat->update(['industri_id' => $this->industri->id]);
        $this->industri->forceFill(['tenant_id' => $pusat->id])->save();
        $this->industriUser->forceFill(['tenant_id' => $pusat->id])->save();

        $institusiUser = $this->makeUser('institusi', 'Kampus Uji');
        $this->institusi = Institusi::create([
            'user_id' => $institusiUser->id,
            'nama_institusi' => 'Kampus Uji',
            'jenis_institusi' => 'kampus',
            'no_hp' => '0812345678',
        ]);

        $this->lowongan = Lowongan::create([
            'industri_id' => $this->industri->id,
            'judul_lowongan' => 'Magang Backend',
            'posisi_magang' => 'Backend Developer',
            'divisi' => 'TI',
            'deskripsi_pekerjaan' => 'Membangun API',
            'requirements' => 'PHP',
            'fasilitas' => 'Sertifikat',
            'kuota_peserta' => 2,
            'status' => 'dibuka',
            'status_verifikasi' => 'disetujui',
        ]);

        $this->pengajuan = Pengajuan::create([
            'institusi_id' => $this->institusi->id,
            'lowongan_id' => $this->lowongan->id,
            'surat_path' => 'surat_magang/uji.pdf',
            'status' => 'approved',
        ]);
    }

    private function lowonganTanpaPengajuan(): Lowongan
    {
        return Lowongan::create($this->lowongan->only([
            'industri_id', 'judul_lowongan', 'posisi_magang', 'divisi', 'deskripsi_pekerjaan',
            'requirements', 'fasilitas', 'kuota_peserta', 'status', 'status_verifikasi',
        ]));
    }

    public function test_admin_tidak_bisa_menghapus_lowongan_yang_punya_pengajuan(): void
    {
        $this->actingAs($this->admin)
            ->delete("/admin/lowongan/{$this->lowongan->id}")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertModelExists($this->lowongan);
        $this->assertModelExists($this->pengajuan);
    }

    public function test_industri_tidak_bisa_menghapus_lowongan_yang_punya_pengajuan(): void
    {
        $this->actingAs($this->industriUser)
            ->delete("/industri/lowongan/{$this->lowongan->id}")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertModelExists($this->lowongan);
        $this->assertModelExists($this->pengajuan);
    }

    public function test_lowongan_tanpa_pengajuan_tetap_bisa_dihapus(): void
    {
        $kosong = $this->lowonganTanpaPengajuan();

        $this->actingAs($this->admin)
            ->delete("/admin/lowongan/{$kosong->id}")
            ->assertRedirect(route('admin.lowongan.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($kosong);
    }

    public function test_admin_tidak_bisa_menghapus_mitra_industri_atau_institusi_yang_punya_pengajuan(): void
    {
        $this->actingAs($this->admin)
            ->delete("/admin/mitra/industri/{$this->industri->id}")
            ->assertSessionHas('error');

        $this->actingAs($this->admin)
            ->delete("/admin/mitra/institusi/{$this->institusi->id}")
            ->assertSessionHas('error');

        $this->assertModelExists($this->industri);
        $this->assertModelExists($this->institusi);
        $this->assertModelExists($this->lowongan);
        $this->assertModelExists($this->pengajuan);
    }

    public function test_database_menolak_penghapusan_lowongan_yang_punya_pengajuan(): void
    {
        $this->expectException(QueryException::class);

        // Lewat jalur lain di luar controller pun pengajuan tidak boleh ikut terhapus.
        DB::table('lowongans')->where('id', $this->lowongan->id)->delete();
    }

    public function test_peserta_yang_pengajuannya_terlanjur_hilang_tetap_tampil_di_admin(): void
    {
        $detail = PengajuanDetail::create([
            'pengajuan_id' => $this->pengajuan->id,
            'nama' => 'Peserta Yatim',
            'email' => 'yatim@test.local',
        ]);
        $intern = $this->makeIntern('Peserta Yatim', attributes: ['pengajuan_detail_id' => $detail->id]);

        // Tiru data lama: pengajuan sudah terhapus berantai sebelum FK diubah ke RESTRICT.
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::table('pengajuan_details')->where('id', $detail->id)->delete();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $this->assertNotNull($intern->fresh()->pengajuan_detail_id);

        $this->actingAs($this->admin)
            ->get('/admin/intern')
            ->assertOk()
            ->assertSee('Peserta Yatim');
    }
}
