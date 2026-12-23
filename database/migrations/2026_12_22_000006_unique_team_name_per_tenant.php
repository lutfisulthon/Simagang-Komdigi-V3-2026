<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nama tim cukup unik di dalam satu kantor (tenant), bukan di seluruh SIMAGANG:
 * dua kantor boleh sama-sama punya "Tim Media".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $t) {
            $t->unique(['tenant_id', 'name'], 'teams_tenant_name_unique');
            $t->dropUnique('teams_name_unique');
        });
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $t) {
            $t->unique('name', 'teams_name_unique');
            $t->dropUnique('teams_tenant_name_unique');
        });
    }
};
