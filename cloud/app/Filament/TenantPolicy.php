<?php

declare(strict_types=1);

namespace App\Filament;

use App\Models\Tenant;
use App\Models\User;

/**
 * Platform admins may look at every chain. Only a non-demo admin may change a chain's plan or trial;
 * nobody deletes a chain from the panel (demo rule, and in real life that is a process, not a button).
 */
final class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return $user->is_platform_admin;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->is_platform_admin && ! $user->is_demo && ! $tenant->is_demo;
    }

    public function delete(User $user, Tenant $tenant): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
