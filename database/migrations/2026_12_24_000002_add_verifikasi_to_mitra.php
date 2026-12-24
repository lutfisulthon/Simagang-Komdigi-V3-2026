<?php

use App\Models\Industri;
use App\Models\Institusi;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Approval akun mitra (industri dan kampus/sekolah), lihat docs/approval-mitra/kontrak-frontend.md.
 *
 * status: draf (belum mengajukan), pending (menunggu admin), disetujui, ditolak.
 * Semua mitra yang sudah ada dianggap disetujui supaya aksesnya tidak terputus. Industri yang
 * sudah berstatus "ditolak" dibiarkan, karena itu keputusan yang diambil dengan sengaja.
 */
return new class extends Migration
{
    private const TABEL = ['industris' => Industri::class, 'institusis' => Institusi::class];

    public function up(): void
    {
        DB::statement("ALTER TABLE industris MODIFY status VARCHAR(20) NOT NULL DEFAULT 'draf'");

        if (! Schema::hasColumn('institusis', 'status')) {
            Schema::table('institusis', fn (Blueprint $t) => $t->string('status', 20)->default('draf')->after('is_active'));
            DB::table('institusis')->update(['status' => 'pending']);
        }

        foreach (array_keys(self::TABEL) as $tabel) {
            if (! Schema::hasColumn($tabel, 'submitted_at')) {
                Schema::table($tabel, function (Blueprint $t) {
                    $t->timestamp('submitted_at')->nullable()->after('status');
                    $t->timestamp('reviewed_at')->nullable()->after('submitted_at');
                    $t->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
                    $t->string('rejection_reason', 500)->nullable()->after('reviewed_by');
                });
            }
        }

        if (! Schema::hasTable('mitra_verifications')) {
            Schema::create('mitra_verifications', function (Blueprint $t) {
                $t->id();
                $t->morphs('mitra');
                $t->string('event', 20); // diajukan, diajukan_ulang, disetujui, ditolak
                $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('actor_name');
                $t->string('note', 500)->nullable();
                $t->timestamp('created_at')->nullable();
            });
        }

        // Data lama: setujui otomatis dan catat di riwayat.
        foreach (self::TABEL as $tabel => $model) {
            foreach (DB::table($tabel)->where('status', 'pending')->pluck('id') as $id) {
                DB::table($tabel)->where('id', $id)->update(['status' => 'disetujui', 'reviewed_at' => now()]);
                DB::table('mitra_verifications')->insert([
                    'mitra_type' => $model,
                    'mitra_id' => $id,
                    'event' => 'disetujui',
                    'actor_name' => 'Sistem',
                    'note' => 'Akun lama, disetujui otomatis saat fitur verifikasi dipasang.',
                    'created_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mitra_verifications');

        foreach (array_keys(self::TABEL) as $tabel) {
            Schema::table($tabel, function (Blueprint $t) {
                $t->dropConstrainedForeignId('reviewed_by');
                $t->dropColumn(['submitted_at', 'reviewed_at', 'rejection_reason']);
            });
        }

        Schema::table('institusis', fn (Blueprint $t) => $t->dropColumn('status'));

        DB::table('industris')->where('status', 'draf')->update(['status' => 'pending']);
        DB::statement("ALTER TABLE industris MODIFY status ENUM('pending','disetujui','ditolak') NOT NULL DEFAULT 'pending'");
    }
};
