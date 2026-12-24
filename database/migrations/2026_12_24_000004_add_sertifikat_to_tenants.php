<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Template dan tanda tangan sertifikat tiap kantor (disimpan di disk privat). BBLSDM memakai berkas bawaan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('sertifikat_template')->nullable()->after('zona_waktu');
            $table->string('sertifikat_ttd')->nullable()->after('sertifikat_template');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn(['sertifikat_template', 'sertifikat_ttd']));
    }
};
