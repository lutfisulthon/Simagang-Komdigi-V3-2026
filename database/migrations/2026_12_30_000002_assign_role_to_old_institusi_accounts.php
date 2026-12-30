<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Kampus/sekolah yang mendaftar sendiri di v3 hanya diberi users.role, tanpa role Spatie. Sekarang hak akses
 * dibaca dari Spatie, jadi tanpa migrasi ini akun mereka tidak bisa masuk (akun industri sudah ditangani di
 * make_industri_tenants). Hanya akun yang belum punya role sama sekali yang diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        $userIds = DB::table('institusis')
            ->whereNotNull('user_id')
            ->whereNotIn('user_id', DB::table('model_has_roles')->where('model_type', 'App\\Models\\User')->select('model_id'))
            ->distinct()
            ->pluck('user_id');

        if ($userIds->isEmpty()) {
            return;
        }

        $roleId = Role::findOrCreate('institusi', 'web')->id;

        DB::table('model_has_roles')->insert($userIds->map(fn ($id) => [
            'role_id' => $roleId, 'model_type' => 'App\\Models\\User', 'model_id' => $id,
        ])->all());

        // Akun kampus bersifat global, tidak ikut kantor mana pun.
        DB::table('users')->whereIn('id', $userIds)->update(['tenant_id' => null]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Sengaja kosong: mencabut role membuat akun kampus tidak bisa masuk lagi.
    }
};
