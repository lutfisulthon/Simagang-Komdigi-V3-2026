<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bukti persetujuan penggunaan data dan NDA per akun, dan izin data peserta pada pengajuan (lihat config/persetujuan.php). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persetujuans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('jenis', 20); // data, nda
            $t->string('versi', 50);
            $t->text('teks'); // isi yang dibaca saat menyetujui, supaya bukti tidak bergantung pada config
            $t->timestamp('disetujui_at');
            $t->unique(['user_id', 'jenis', 'versi']);
        });

        Schema::table('pengajuans', function (Blueprint $t) {
            $t->timestamp('izin_data_at')->nullable();
            $t->string('izin_data_versi', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuans', fn (Blueprint $t) => $t->dropColumn(['izin_data_at', 'izin_data_versi']));
        Schema::dropIfExists('persetujuans');
    }
};
