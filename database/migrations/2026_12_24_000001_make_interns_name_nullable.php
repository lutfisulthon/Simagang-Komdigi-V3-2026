<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nama peserta diambil dari users.name. Kolom interns.name sudah dihapus di database live, tapi masih ada
 * (wajib diisi) di database yang dibuat dari migration, sehingga menambah peserta gagal di sana.
 * Kolomnya dibuat opsional, tidak dihapus, supaya data lama di database lokal tetap ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('interns', 'name')) {
            DB::statement('ALTER TABLE interns MODIFY name VARCHAR(255) NULL');
        }
    }

    public function down(): void
    {
        // Sengaja kosong: baris baru tanpa nama tidak bisa dikembalikan ke NOT NULL.
    }
};
