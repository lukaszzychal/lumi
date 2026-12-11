<?php

declare(strict_types=1);

namespace App\Features\Services;

use App\Domain\Access\Role;
use App\Models\SalonService;
use App\Models\User;

/** Registered for SalonService (per-salon price and duration) and Service (the chain's catalogue). */
final class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role?->runsSalon() === true;
    }

    /** The owner adds services anywhere; a manager to her own salon (creating a new catalogue entry if needed). */
    public function create(User $user, int $salonId): bool
    {
        return $user->role === Role::Owner || ($user->role === Role::Manager && $user->salon_id === $salonId);
    }

    /** Price and duration are set per salon: the owner everywhere, a manager in her salon. */
    public function update(User $user, SalonService $offer): bool
    {
        return $this->create($user, $offer->salon_id);
    }

    /** Names and archiving affect every salon, so they belong to the owner. */
    public function manageCatalogue(User $user): bool
    {
        return $user->role === Role::Owner;
    }
}
