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
        return $user->role?->runsSalon() === true;
    }

    /** May she add people at all right now (role, then a free seat in the plan)? Which role and salon is mayAssign. */
    public function create(User $user): Response
    {
        if ($user->role?->runsSalon() !== true || $user->tenant === null) {
            return Response::deny('Nie możesz dodawać osób do zespołu.');
        }

        return $this->allowance->canAddStaff($user->tenant)
            ? Response::allow()
            : Response::deny($user->tenant->plan->staffLimitMessage());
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
    public static function mayAssign(User $user, Role $role, ?int $salonId): bool
    {
        return match ($user->role) {
            Role::Owner => true,
            Role::Manager => in_array($role, [Role::Stylist, Role::Reception], true) && $salonId === $user->salon_id,
            default => false,
        };
    }

    /** @return list<Role> the roles she can hand out, in her own salon for a manager */
    public static function assignableRoles(User $user): array
    {
        return array_values(array_filter(Role::cases(), fn (Role $role) => self::mayAssign($user, $role, $role === Role::Owner ? null : $user->salon_id)));
    }
}
