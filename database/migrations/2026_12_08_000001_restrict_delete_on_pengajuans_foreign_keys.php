<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan magang tidak boleh lagi ikut terhapus diam-diam.
 *
 * Sebelumnya pengajuans.lowongan_id dan pengajuans.institusi_id memakai CASCADE, sehingga
 * menghapus lowongan (atau mitra industri/institusi) ikut menghapus semua pengajuan beserta
 * detail pesertanya. Peserta magang yang sudah diterima tetap ada di tabel interns, tetapi
 * pengajuan_detail_id-nya menunjuk ke data yang hilang sehingga tidak tampil di halaman admin.
 *
 * Kini RESTRICT: lowongan/mitra yang masih punya pengajuan tidak bisa dihapus. Controller
 * menolak lebih dulu dengan pesan yang jelas; FK ini pengaman terakhir di level database.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuans', function (Blueprint $table) {
            $table->dropForeign(['lowongan_id']);
            $table->dropForeign(['institusi_id']);
        });

        Schema::table('pengajuans', function (Blueprint $table) {
            $table->foreign('lowongan_id')->references('id')->on('lowongans')->restrictOnDelete();
            $table->foreign('institusi_id')->references('id')->on('institusis')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuans', function (Blueprint $table) {
            $table->dropForeign(['lowongan_id']);
            $table->dropForeign(['institusi_id']);
        });

        Schema::table('pengajuans', function (Blueprint $table) {
            $table->foreign('lowongan_id')->references('id')->on('lowongans')->cascadeOnDelete();
            $table->foreign('institusi_id')->references('id')->on('institusis')->cascadeOnDelete();
        });
    }
};
