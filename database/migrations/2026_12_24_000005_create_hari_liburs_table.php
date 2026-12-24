<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan hari libur per kantor. Hanya menyimpan perbedaan dari daftar resmi (config/hari_libur.php):
 * jenis "libur" = libur tambahan kantor, "masuk" = libur resmi yang tetap masuk di kantor ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hari_liburs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('jenis', 10);
            $table->string('keterangan', 150)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hari_liburs');
    }
};
