<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2 multi-tenant: tenant_id untuk tabel "salinan".
 * Tenant tabel ini sebenarnya bisa ditelusuri dari induknya (intern / workspace),
 * tapi tetap disimpan langsung karena sering dipakai rekap dan query DB::table.
 *
 * Isi data lama: disalin dari induknya. Baris tanpa induk ber-tenant
 * (mis. channel "pengumuman" tanpa workspace) memakai tenant pembuatnya,
 * lalu BBLSDM sebagai cadangan, karena semua data lama milik BBLSDM.
 *
 * Aman dijalankan ulang bila sempat gagal di tengah: kolom yang sudah ada dilewati.
 */
return new class extends Migration
{
    private const KODE_BBLSDM = 'bblsdm-makassar';

    /** tabel => [kolom induk, tabel induk] */
    private const TABLES = [
        'attendances'             => ['intern_id', 'interns'],
        'logbooks'                => ['intern_id', 'interns'],
        'certificates'            => ['intern_id', 'interns'],
        'final_reports'           => ['intern_id', 'interns'],
        'micro_skill_submissions' => ['intern_id', 'interns'],
        'channels'                => ['workspace_id', 'workspaces'],
        'tasks'                   => ['workspace_id', 'workspaces'],
    ];

    public function up(): void
    {
        $bblsdmId = DB::table('tenants')->where('kode', self::KODE_BBLSDM)->value('id');

        if (! $bblsdmId) {
            throw new RuntimeException('Tenant BBLSDM belum ada. Jalankan migration 2026_12_22_000002 terlebih dahulu.');
        }

        foreach (self::TABLES as $table => [$fk, $parent]) {
            if (! Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->foreignId('tenant_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('tenants')
                        ->restrictOnDelete();
                });
            }

            // 1. Salin dari induk.
            DB::table($table)
                ->join($parent, "{$parent}.id", '=', "{$table}.{$fk}")
                ->whereNull("{$table}.tenant_id")
                ->update(["{$table}.tenant_id" => DB::raw("{$parent}.tenant_id")]);
        }

        // 2. Channel tanpa workspace (mis. pengumuman): ikut tenant pembuatnya.
        DB::table('channels')
            ->join('users', 'users.id', '=', 'channels.created_by')
            ->whereNull('channels.tenant_id')
            ->update(['channels.tenant_id' => DB::raw('users.tenant_id')]);

        // 3. Sisa yang masih kosong: data lama milik BBLSDM.
        foreach (array_keys(self::TABLES) as $table) {
            DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => $bblsdmId]);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(array_keys(self::TABLES)) as $table) {
            if (! Schema::hasColumn($table, 'tenant_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('tenant_id');
            });
        }
    }
};
