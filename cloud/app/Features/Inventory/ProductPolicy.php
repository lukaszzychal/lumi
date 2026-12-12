<?php

declare(strict_types=1);

namespace App\Features\Inventory;

use App\Domain\Access\Role;
use App\Models\Product;
use App\Models\User;

/** Products are one catalogue for the whole chain: the owner keeps it; managers set the thresholds of their salon. */
final class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role?->managesStock() === true;
    }

    public function create(User $user): bool
    {
        return $user->role === Role::Owner;
    }

    public function update(User $user, Product $product): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->create($user);
    }

    /** Low-stock thresholds: the owner in every salon, a manager in her own. */
    public function setThresholds(User $user, Product $product): bool
    {
        return $this->viewAny($user);
    }
}
