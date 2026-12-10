<?php

declare(strict_types=1);

namespace App\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

final class TenantScope implements Scope
{
    /** @param Builder<Model> $builder */
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);
        $column = $model->qualifyColumn('tenant_id');

        if ($context->id() !== null) {
            $builder->where($column, $context->id());

            return;
        }
        if ($context->isSystem()) {
            return;
        }
        // No tenant, no system mode: return nothing rather than everything.
        $builder->whereRaw('false');
    }
}
