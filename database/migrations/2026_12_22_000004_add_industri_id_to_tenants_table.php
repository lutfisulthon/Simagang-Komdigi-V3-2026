<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 3 multi-tenant: tandai data industri yang mewakili balai itu sendiri
 * (penyelenggara lowongan internal), menggantikan pencarian berdasarkan nama
 * 'BBLSDM Komdigi Makassar' yang ditulis langsung di kode.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tenants', 'industri_id')) {
            Schema::table('tenants', function (Blueprint $t) {
                $t->foreignId('industri_id')->nullable()->after('kode')
                    ->constrained('industris')->nullOnDelete();
            });
        }

        // Industri balai = industri di tenant yang sama dengan nama yang sama dengan tenant.
        foreach (DB::table('tenants')->whereNull('industri_id')->get() as $tenant) {
            $industriId = DB::table('industris')
                ->where('tenant_id', $tenant->id)
                ->where('nama_industri', $tenant->nama_tenant)
                ->orderBy('id')
                ->value('id');

            if ($industriId) {
                DB::table('tenants')->where('id', $tenant->id)->update(['industri_id' => $industriId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenants', 'industri_id')) {
            Schema::table('tenants', function (Blueprint $t) {
                $t->dropConstrainedForeignId('industri_id');
            });
        }
    }
};
