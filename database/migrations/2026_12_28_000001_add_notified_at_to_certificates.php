<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Kapan peserta dikabari bahwa sertifikatnya terbit (kosong = belum). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', fn (Blueprint $t) => $t->timestamp('notified_at')->nullable()->after('issue_date'));

        // Sertifikat yang sudah terbit sebelum fitur ini ada tidak perlu dikabarkan lagi.
        DB::table('certificates')->whereDate('issue_date', '<=', now()->toDateString())->update(['notified_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('certificates', fn (Blueprint $t) => $t->dropColumn('notified_at'));
    }
};
