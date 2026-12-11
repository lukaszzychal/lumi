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
        if (! $this->mayAssign($user, $role, $salonId) || $user->tenant === null) {
            return Response::deny('Nie możesz dodać tej osoby.');
        }

        return $this->allowance->canAddStaff($user->tenant)
            ? Response::allow()
            : Response::deny($this->limitMessage($user));
    }

    /** Owners edit everybody in the chain; managers the stylists and reception of their own salon. */
    public function update(User $user, User $member): bool
    {
        return match ($user->role) {
            Role::Owner => true,
            Role::Manager => $member->salon_id === $user->salon_id && in_array($member->role, [Role::Stylist, Role::Reception], true),
            default => false,
        };
    }

    /** May this person give someone that role in that salon (on create and on edit)? */
    public function mayAssign(User $user, Role $role, ?int $salonId): bool
    {
        return match ($user->role) {
            Role::Owner => true,
            Role::Manager => in_array($role, [Role::Stylist, Role::Reception], true) && $salonId === $user->salon_id,
            default => false,
        };
    }

    public function limitMessage(User $user): string
    {
        $plan = $user->tenant?->plan;

        return $plan === null ? 'Limit planu.' : "Plan {$plan->label()} pozwala na {$plan->limits()->staff} aktywnych kont w zespole. Zmień plan albo wyłącz konto osoby, która już nie pracuje.";
    }
}
