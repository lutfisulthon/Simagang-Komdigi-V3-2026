<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2 multi-tenant:
 * 1. Buat tenant pertama, BBLSDM Komdigi Makassar.
 * 2. Tambah kolom tenant_id ke tabel milik tenant.
 * 3. Isi semua data lama dengan tenant BBLSDM, supaya data history tetap punya pemilik.
 *
 * Kolom dibuat nullable dulu: kode yang membuat data baru belum mengisi tenant_id (dikerjakan di Fase 3).
 * Di tabel users, tenant_id NULL memang disengaja untuk akun global: super_admin dan institusi (kampus/sekolah).
 * system_settings dan page_views sengaja tidak diberi tenant_id (pengaturan sistem & penghitung halaman publik).
 * public_chat_members juga tidak: kuncinya user_id, jadi tenant-nya cukup diambil dari users.
 *
 * Aman dijalankan ulang bila sempat gagal di tengah: kolom yang sudah ada dilewati.
 */
return new class extends Migration
{
    private const KODE_BBLSDM = 'bblsdm-makassar';

    /** Tabel milik tenant langsung. */
    private const TABLES = [
        'users',
        'teams',
        'mentors',
        'interns',
        'industris',
        'lowongans',
        'pengajuans',
        'workspaces',
        'sharing_sessions',
        'activity_posts',
        'public_chat_messages',
    ];

    /** Role yang berlaku lintas tenant (tenant_id dibiarkan NULL). */
    private const GLOBAL_ROLES = ['super_admin', 'institusi'];

    public function up(): void
    {
        // 1. Tenant pertama (data diambil dari profil BBLSDM yang sudah ada).
        $tenantId = DB::table('tenants')->where('kode', self::KODE_BBLSDM)->value('id');

        if (! $tenantId) {
            $tenantId = DB::table('tenants')->insertGetId([
                'nama_tenant'    => 'BBLSDM Komdigi Makassar',
                'kode'           => self::KODE_BBLSDM,
                'logo'           => 'vendor/logo_komdigi.png',
                'alamat'         => 'Jl. Prof. Dr. Abdurrahman Basalamah II No.25',
                'kota_kabupaten' => 'Kota Makassar',
                'email'          => null,
                'nomor_telepon'  => '0411-4660084',
                'zona_waktu'     => 'Asia/Makassar',
                'is_active'      => true,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        }

        // 2. Kolom tenant_id + foreign key (restrict: tenant yang masih punya data tidak bisa dihapus).
        foreach (self::TABLES as $table) {
            if (Schema::hasColumn($table, 'tenant_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('tenant_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('tenants')
                    ->restrictOnDelete();
            });
        }

        // 3. Isi data lama dengan tenant BBLSDM.
        $globalUserIds = DB::table('users')
            // Kolom users.role sudah dihapus di database live; role dibaca dari Spatie.
            ->when(Schema::hasColumn('users', 'role'), fn ($q) => $q->whereIn('role', self::GLOBAL_ROLES))
            ->orWhereIn('id', function ($q) {
                $q->select('model_has_roles.model_id')
                    ->from('model_has_roles')
                    ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                    ->where('model_has_roles.model_type', 'App\\Models\\User')
                    ->whereIn('roles.name', self::GLOBAL_ROLES);
            })
            ->pluck('id');

        DB::table('users')
            ->whereNotIn('id', $globalUserIds)
            ->update(['tenant_id' => $tenantId]);

        foreach (array_diff(self::TABLES, ['users']) as $table) {
            DB::table($table)->update(['tenant_id' => $tenantId]);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::TABLES) as $table) {
            if (! Schema::hasColumn($table, 'tenant_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('tenant_id');
            });
        }

        DB::table('tenants')->where('kode', self::KODE_BBLSDM)->delete();
    }
};
