<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Role "industri" dipakai pendaftaran mitra industri dan menu Mitra admin,
 * tetapi belum pernah dibuat di RoleAndPermissionSeeder. Tanpa role ini akun
 * industri tersimpan tanpa hak akses dan tidak bisa masuk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Role::findOrCreate('industri', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Sengaja tidak menghapus role: akun industri yang sudah ada bergantung padanya.
    }
};
