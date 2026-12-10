<?php

declare(strict_types=1);

namespace App\Features\Team;

use App\Domain\Access\Role;
use App\Features\Billing\PlanAllowance;
use App\Models\User;
use Illuminate\Auth\Access\Response;

final class TeamPolicy
{
    public function __construct(private readonly PlanAllowance $allowance) {}

    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Owner, Role::Manager);
    }

    /** Owners add anyone; managers add stylists and reception to their own salon. */
    public function create(User $user, Role $role, ?int $salonId): Response
    {
        $allowed = match ($user->role) {
            Role::Owner => true,
            Role::Manager => in_array($role, [Role::Stylist, Role::Reception], true) && $salonId === $user->salon_id,
            default => false,
        };
        if (! $allowed || $user->tenant === null) {
            return Response::deny('Nie możesz dodać tej osoby.');
        }

        return $this->allowance->canAddStaff($user->tenant)
            ? Response::allow()
            : Response::deny("Plan {$user->tenant->plan->label()} pozwala na {$user->tenant->plan->limits()->staff} kont w zespole. Zmień plan, aby dodać kolejną osobę.");
    }
}
