<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;

/**
 * Pasang penyaring tenant otomatis (TenantScope) pada model.
 * Dipakai bersama BelongsToTenant. Dipasang bertahap per model selama Fase 3.
 *
 * Untuk sengaja melihat data semua tenant: Model::withoutGlobalScope(TenantScope::class).
 */
trait TenantScoped
{
    public static function bootTenantScoped(): void
    {
        static::addGlobalScope(new TenantScope());
    }
}
