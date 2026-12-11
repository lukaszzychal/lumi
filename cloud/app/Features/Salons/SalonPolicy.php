<?php

declare(strict_types=1);

namespace App\Features\Salons;

use App\Domain\Access\Role;
use App\Features\Billing\PlanAllowance;
use App\Models\Salon;
use App\Models\User;
use Illuminate\Auth\Access\Response;

final class SalonPolicy
{
    public function __construct(private readonly PlanAllowance $allowance) {}

    /** The owner sees every salon; a manager sees (and edits) her own. */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Owner, Role::Manager);
    }

    public function create(User $user): Response
    {
        if ($user->role !== Role::Owner || $user->tenant === null) {
            return Response::deny('Salony dodaje właścicielka sieci.');
        }

        return $this->allowance->canAddSalon($user->tenant)
            ? Response::allow()
            : Response::deny("Plan {$user->tenant->plan->label()} pozwala na liczbę salonów: {$user->tenant->plan->limits()->salons}, i ten limit jest już wykorzystany. Aby dodać kolejny salon, zmień plan w zakładce Abonament.");
    }

    public function update(User $user, Salon $salon): bool
    {
        return $user->role === Role::Owner || ($user->role === Role::Manager && $user->salon_id === $salon->id);
    }
}
