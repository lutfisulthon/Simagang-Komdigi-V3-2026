<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Penanda tangan surat balasan tiap kantor (gambarnya di disk privat). BBLSDM memakai berkas bawaan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('surat_ttd')->nullable()->after('sertifikat_jabatan_ttd');
            $table->string('surat_nama_ttd')->nullable()->after('surat_ttd');
            $table->string('surat_jabatan_ttd')->nullable()->after('surat_nama_ttd');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn(['surat_ttd', 'surat_nama_ttd', 'surat_jabatan_ttd']));
    }
};
