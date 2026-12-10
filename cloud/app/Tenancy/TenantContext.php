<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Models\Tenant;
use Closure;

/**
 * The chain the current request, job or command works for. Registered as a scoped instance,
 * so every request and every queued job starts with an empty context.
 *
 * Fail closed: with no tenant and no explicit system mode, tenant-owned models return nothing.
 */
final class TenantContext
{
    private ?int $tenantId = null;

    private bool $system = false;

    public function set(Tenant|int $tenant): void
    {
        $this->tenantId = $tenant instanceof Tenant ? $tenant->getKey() : $tenant;
        $this->system = false;
    }

    public function id(): ?int
    {
        return $this->tenantId;
    }

    public function requireId(): int
    {
        return $this->tenantId ?? throw new MissingTenant('No tenant in the current context.');
    }

    public function isSystem(): bool
    {
        return $this->system;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function runAs(Tenant|int $tenant, Closure $callback): mixed
    {
        return $this->swap(fn () => $this->set($tenant), $callback);
    }

    /**
     * Cross-tenant access for code that must see every chain: the scheduler, the platform panel, seeders.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function runAsSystem(Closure $callback): mixed
    {
        return $this->swap(function (): void {
            $this->tenantId = null;
            $this->system = true;
        }, $callback);
    }

    public function enterSystemMode(): void
    {
        $this->tenantId = null;
        $this->system = true;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function swap(Closure $enter, Closure $callback): mixed
    {
        [$tenantId, $system] = [$this->tenantId, $this->system];
        $enter();
        try {
            return $callback();
        } finally {
            [$this->tenantId, $this->system] = [$tenantId, $system];
        }
    }
}
