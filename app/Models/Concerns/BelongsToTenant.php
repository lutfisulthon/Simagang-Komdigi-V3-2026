<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Untuk model yang datanya milik satu tenant (balai).
 *
 * Saat data baru dibuat dan tenant_id belum diisi, tenant_id diisi otomatis dari:
 *   1. induknya (relasi di tenantParents(), dicoba berurutan), mis. absensi dari intern;
 *   2. tenant yang sedang dipaksa lewat Tenant::runAs() (seeder, perintah terjadwal);
 *   3. tenant user yang sedang login.
 * Bila semuanya kosong (mis. dibuat super admin), tenant_id dibiarkan NULL.
 *
 * Penyaring data per tenant (global scope) BELUM dipasang di sini: itu Fase 3.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::creating(function ($model) {
            if (empty($model->tenant_id)) {
                $model->tenant_id = $model->resolveTenantId();
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Nama relasi belongsTo yang dipakai untuk mewarisi tenant, dicoba berurutan.
     * Override di model, mis. ['intern'] atau ['workspace', 'creator'].
     */
    public function tenantParents(): array
    {
        return [];
    }

    protected function resolveTenantId(): ?int
    {
        return $this->tenantIdFromParentOrCurrent();
    }

    protected function tenantIdFromParentOrCurrent(): ?int
    {
        foreach ($this->tenantParents() as $relation) {
            $tenantId = $this->tenantIdFromParent($relation);

            if ($tenantId) {
                return $tenantId;
            }
        }

        return Tenant::currentId();
    }

    /** Ambil tenant_id induk langsung dari database, tanpa scope apa pun. */
    protected function tenantIdFromParent(string $relation): ?int
    {
        if (! method_exists($this, $relation)) {
            return null;
        }

        $belongsTo = $this->{$relation}();

        if (! $belongsTo instanceof BelongsTo) {
            return null;
        }

        $parentKey = $this->getAttribute($belongsTo->getForeignKeyName());

        if (! $parentKey) {
            return null;
        }

        $related = $belongsTo->getRelated();

        return $related->newQueryWithoutScopes()
            ->where($belongsTo->getOwnerKeyName(), $parentKey)
            ->value($related->qualifyColumn('tenant_id'));
    }
}
