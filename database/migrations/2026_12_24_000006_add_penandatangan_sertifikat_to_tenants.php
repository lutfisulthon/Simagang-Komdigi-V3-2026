<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Kantor memilih desain sertifikat bawaan (nama dan jabatan penanda tangan diisi di form) atau PDF sendiri. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('sertifikat_jenis', 10)->default('bawaan')->after('zona_waktu');
            $table->string('sertifikat_nama_ttd')->nullable()->after('sertifikat_ttd');
            $table->string('sertifikat_jabatan_ttd')->nullable()->after('sertifikat_nama_ttd');
        });

        // Kantor yang sudah mengunggah template tetap memakai templatenya.
        DB::table('tenants')->whereNotNull('sertifikat_template')->update(['sertifikat_jenis' => 'sendiri']);
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn(['sertifikat_jenis', 'sertifikat_nama_ttd', 'sertifikat_jabatan_ttd']));
    }
};
