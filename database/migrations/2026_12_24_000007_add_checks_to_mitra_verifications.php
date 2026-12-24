<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Poin pemeriksaan yang dicentang admin saat menyetujui mitra (jejak keputusan). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mitra_verifications', fn (Blueprint $t) => $t->json('checks')->nullable()->after('note'));
    }

    public function down(): void
    {
        Schema::table('mitra_verifications', fn (Blueprint $t) => $t->dropColumn('checks'));
    }
};
