<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * #pengumuman tidak lagi satu untuk semua kantor. Channel lama beserta seluruh pesannya tetap milik BBLSDM;
 * anggota dari kantor lain dipindah ke #pengumuman kantornya sendiri (kosong).
 */
return new class extends Migration
{
    public function up(): void
    {
        $pusat = DB::table('tenants')->where('kode', 'bblsdm-makassar')->value('id');

        DB::table('channels')->whereNull('workspace_id')->whereNull('tenant_id')->update(['tenant_id' => $pusat]);

        $lama = DB::table('channels')->whereNull('workspace_id')->where('type', 'announcement')
            ->where('tenant_id', $pusat)->orderBy('id')->first();

        if (! $lama) {
            return;
        }

        $pindah = DB::table('channel_members')
            ->join('users', 'users.id', '=', 'channel_members.user_id')
            ->where('channel_members.channel_id', $lama->id)
            ->whereNotNull('users.tenant_id')
            ->where('users.tenant_id', '!=', $pusat)
            ->get(['users.id as user_id', 'users.tenant_id'])
            ->groupBy('tenant_id');

        foreach ($pindah as $tenantId => $anggota) {
            $baru = DB::table('channels')->whereNull('workspace_id')->where('type', 'announcement')->where('tenant_id', $tenantId)->value('id')
                ?? DB::table('channels')->insertGetId([
                    'tenant_id' => $tenantId, 'workspace_id' => null, 'type' => 'announcement', 'name' => 'pengumuman',
                    'created_by' => $lama->created_by, 'created_at' => now(), 'updated_at' => now(),
                ]);

            DB::table('channel_members')->insertOrIgnore($anggota->map(fn ($u) => [
                'channel_id' => $baru, 'user_id' => $u->user_id, 'created_at' => now(), 'updated_at' => now(),
            ])->all());

            DB::table('channel_members')->where('channel_id', $lama->id)->whereIn('user_id', $anggota->pluck('user_id'))->delete();
        }
    }

    public function down(): void
    {
        // Tidak dibalik: pesan yang sudah ditulis di #pengumuman tiap kantor tidak boleh tercampur atau hilang.
    }
};
