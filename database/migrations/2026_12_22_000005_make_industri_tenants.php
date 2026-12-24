<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Fase 3 multi-tenant, model "kantor lain = akun industri":
 * setiap industri (selain BBLSDM pusat) menjadi tenant sendiri, dan data magang miliknya
 * ikut pindah: akun industri, lowongan, pengajuan ke lowongan itu, peserta yang diterima
 * lewat pengajuan itu beserta akun, absensi, logbook, sertifikat, laporan akhir,
 * microskill, dan workspace pribadinya.
 *
 * Juga memastikan role Spatie "industri" ada dan terpasang di akun industri lama
 * (pendaftaran dari landing page sebelumnya hanya mengisi kolom users.role).
 *
 * Aman dijalankan ulang: industri yang sudah punya tenant dilewati.
 */
return new class extends Migration
{
    private const KODE_PUSAT = 'bblsdm-makassar';

    private const TURUNAN_INTERN = ['attendances', 'logbooks', 'certificates', 'final_reports', 'micro_skill_submissions'];

    public function up(): void
    {
        $this->pastikanRoleIndustri();

        $sudahPunyaTenant = DB::table('tenants')->whereNotNull('industri_id')->pluck('industri_id');

        foreach (DB::table('industris')->whereNotIn('id', $sudahPunyaTenant)->orderBy('id')->get() as $industri) {
            $tenantId = $this->buatTenant($industri);
            $this->pindahkanData($industri, $tenantId);
        }
    }

    public function down(): void
    {
        $pusatId = DB::table('tenants')->where('kode', self::KODE_PUSAT)->value('id');
        $tenantIds = DB::table('tenants')->where('kode', 'like', 'industri-%')->pluck('id');

        if ($tenantIds->isEmpty()) {
            return;
        }

        foreach (['users', 'industris', 'lowongans', 'pengajuans', 'interns', 'workspaces', 'channels', 'tasks',
            ...self::TURUNAN_INTERN] as $table) {
            DB::table($table)->whereIn('tenant_id', $tenantIds)->update(['tenant_id' => $pusatId]);
        }

        DB::table('tenants')->whereIn('id', $tenantIds)->delete();
    }

    private function pastikanRoleIndustri(): void
    {
        $roleId = DB::table('roles')->where('name', 'industri')->where('guard_name', 'web')->value('id')
            ?? DB::table('roles')->insertGetId([
                'name' => 'industri', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
            ]);

        $sudah = DB::table('model_has_roles')->where('role_id', $roleId)
            ->where('model_type', 'App\\Models\\User')->pluck('model_id');

        $akunIndustri = DB::table('users')
            // Kolom users.role sudah dihapus di database live.
            ->when(Schema::hasColumn('users', 'role'), fn ($q) => $q->where('role', 'industri'))
            ->orWhereIn('id', DB::table('industris')->select('user_id'))
            ->pluck('id')
            ->diff($sudah)
            // Akun pemilik industri BBLSDM (super admin) bukan akun industri.
            ->diff(DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->whereIn('roles.name', ['super_admin', 'admin_full', 'admin_user_manager', 'admin_data_manager'])
                ->pluck('model_has_roles.model_id'));

        foreach ($akunIndustri as $userId) {
            DB::table('model_has_roles')->insert([
                'role_id' => $roleId, 'model_type' => 'App\\Models\\User', 'model_id' => $userId,
            ]);
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function buatTenant(object $industri): int
    {
        $dasar = 'industri-' . (Str::slug($industri->nama_industri) ?: $industri->id);
        $kode = $dasar;
        for ($i = 2; DB::table('tenants')->where('kode', $kode)->exists(); $i++) {
            $kode = $dasar . '-' . $i;
        }

        return DB::table('tenants')->insertGetId([
            'nama_tenant'    => $industri->nama_industri,
            'kode'           => $kode,
            'industri_id'    => $industri->id,
            'logo'           => $industri->logo_industri,
            'alamat'         => $industri->alamat_industri,
            'kota_kabupaten' => $industri->kota_kabupaten,
            'email'          => $industri->email_industri,
            'nomor_telepon'  => $industri->nomor_telepon_industri,
            'zona_waktu'     => 'Asia/Makassar',
            'is_active'      => true,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    private function pindahkanData(object $industri, int $tenantId): void
    {
        $set = ['tenant_id' => $tenantId];

        DB::table('industris')->where('id', $industri->id)->update($set);
        DB::table('users')->where('id', $industri->user_id)->update($set);

        $lowonganIds = DB::table('lowongans')->where('industri_id', $industri->id)->pluck('id');
        DB::table('lowongans')->whereIn('id', $lowonganIds)->update($set);

        $pengajuanIds = DB::table('pengajuans')->whereIn('lowongan_id', $lowonganIds)->pluck('id');
        DB::table('pengajuans')->whereIn('id', $pengajuanIds)->update($set);

        $interns = DB::table('interns')
            ->whereIn('pengajuan_detail_id', DB::table('pengajuan_details')->whereIn('pengajuan_id', $pengajuanIds)->select('id'))
            ->get(['id', 'user_id']);
        $internIds = $interns->pluck('id');

        DB::table('interns')->whereIn('id', $internIds)->update($set);
        DB::table('users')->whereIn('id', $interns->pluck('user_id')->filter())->update($set);

        foreach (self::TURUNAN_INTERN as $table) {
            DB::table($table)->whereIn('intern_id', $internIds)->update($set);
        }

        $workspaceIds = DB::table('workspaces')->where('type', 'intern')->whereIn('intern_id', $internIds)->pluck('id');
        DB::table('workspaces')->whereIn('id', $workspaceIds)->update($set);
        DB::table('channels')->whereIn('workspace_id', $workspaceIds)->update($set);
        DB::table('tasks')->whereIn('workspace_id', $workspaceIds)->update($set);
    }
};
