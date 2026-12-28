<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Tanggal terakhir yang alfanya sudah dicatat. Diisi kemarin, agar hari sebelum fitur ini dipasang tidak disusulkan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->date('alfa_sampai')->nullable()->after('zona_waktu'));

        DB::table('tenants')->update(['alfa_sampai' => now('Asia/Makassar')->subDay()->toDateString()]);
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('alfa_sampai'));
    }
};
