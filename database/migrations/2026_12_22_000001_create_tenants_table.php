<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel tenants: satu baris per balai/kantor yang memakai SIMAGANG.
 * Tenant dikenali dari akun (users.tenant_id), bukan dari subdomain.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();

            // Identitas balai
            $table->string('nama_tenant');
            $table->string('kode')->unique(); // slug, mis. bblsdm-makassar: dipakai filter balai & folder file
            $table->string('logo')->nullable();

            // Alamat & kontak (ditampilkan menggantikan teks BBLSDM yang tertulis langsung di view)
            $table->text('alamat')->nullable();
            $table->string('kota_kabupaten')->nullable();
            $table->string('email')->nullable();
            $table->string('nomor_telepon')->nullable();

            // Zona waktu untuk absensi & jadwal: Asia/Jakarta (WIB), Asia/Makassar (WITA), Asia/Jayapura (WIT)
            $table->string('zona_waktu')->default('Asia/Makassar');

            // Tenant nonaktif tidak bisa login (diatur super admin)
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
