<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Every tenant-owned model uses this trait: reads are filtered to the current chain and new rows get its id.
 * Writing a row for another chain from inside a tenant context is a programming error and throws.
 *
 * @mixin Model
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        $guard = static function (Model $model): void {
            $current = app(TenantContext::class)->id();
            if ($current === null) {
                if ($model->getAttribute('tenant_id') === null) {
                    throw new MissingTenant('Cannot save '.$model::class.' without a tenant.');
                }

                return;
            }
            if ($model->getAttribute('tenant_id') === null) {
                $model->setAttribute('tenant_id', $current);
            } elseif ((int) $model->getAttribute('tenant_id') !== $current) {
                throw new CrossTenantWrite('Refused to write '.$model::class.' of another tenant.');
            }
        };

        static::creating($guard);
        static::updating($guard);
        static::deleting($guard);
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
