<?php

use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Concurrency');

/** Run the rest of the test as code of one chain (what the middleware does for a request). */
function inTenant(Tenant|int $tenant): TenantContext
{
    $context = app(TenantContext::class);
    $context->set($tenant);

    return $context;
}
