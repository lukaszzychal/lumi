<?php

declare(strict_types=1);

namespace App\Features\Services;

use App\Domain\Access\Role;
use App\Models\SalonService;
use App\Models\User;

final class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role !== null;
    }

    /** Price and duration are set per salon: the owner everywhere, a manager in her salon. */
    public function update(User $user, SalonService $offer): bool
    {
        return $user->role === Role::Owner || ($user->role === Role::Manager && $user->salon_id === $offer->salon_id);
    }
}
