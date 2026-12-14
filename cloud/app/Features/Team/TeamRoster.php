<?php

declare(strict_types=1);

namespace App\Features\Team;

use App\Domain\Access\Role;
use App\Features\Billing\PlanAllowance;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Adding and changing people in a chain's team, with the rules that keep the chain workable:
 * roles a person may hand out, the plan's seats, at least one active owner, and demo logins that must keep working.
 */
final class TeamRoster
{
    public function __construct(private readonly PlanAllowance $allowance) {}

    /** New people get a random password and set their own one via "forgot password" in a real install. */
    public function add(User $actor, TeamMemberData $data): User
    {
        $this->assertMayAssign($actor, $data);
        if ($actor->tenant !== null && ! $this->allowance->canAddStaff($actor->tenant)) {
            throw new TeamChangeRefused('role', $actor->tenant->plan->staffLimitMessage());
        }

        $person = new User(['name' => $data->name, 'email' => $data->email, 'phone' => $data->phone, 'password' => Str::password(32)]);
        $person->role = $data->role;
        $person->salon_id = $data->salonId;
        $person->save();

        return $person;
    }

    public function update(User $actor, User $member, TeamMemberData $data): User
    {
        $active = $data->active ?? $member->is_active;
        $this->assertMayAssign($actor, $data);
        $this->guardDemoAccount($member, $data, $active);
        $this->guardLastOwner($member, $data->role, $active);
        if ($member->id === $actor->id && ! $active) {
            throw new TeamChangeRefused('is_active', 'Nie możesz wyłączyć własnego konta.');
        }
        if ($active && ! $member->is_active && $actor->tenant !== null && ! $this->allowance->canAddStaff($actor->tenant)) {
            throw new TeamChangeRefused('is_active', $actor->tenant->plan->staffLimitMessage());
        }

        $member->fill(['name' => $data->name, 'email' => $data->email, 'phone' => $data->phone]);
        $member->role = $data->role;
        $member->salon_id = $data->salonId;
        $member->is_active = $active;
        $member->save();

        return $member;
    }

    /**
     * Why this person cannot be removed at all, or null. Shown next to the disabled button and checked again on removal.
     */
    public static function removalBlockedBecause(User $actor, User $member): ?string
    {
        return match (true) {
            $member->is_demo => 'Konto demo: nie można usunąć.',
            $member->id === $actor->id => 'Nie możesz usunąć własnego konta.',
            $member->role === Role::Owner && User::query()->where('role', Role::Owner)->where('is_active', true)->whereKeyNot($member->id)->doesntExist() => 'W sieci musi zostać co najmniej jedna aktywna właścicielka.',
            default => null,
        };
    }

    /** Visits point at a stylist, so someone with visits is deactivated (history stays) instead of deleted. */
    public static function hasVisits(User $member): bool
    {
        return Appointment::query()->where('stylist_id', $member->id)->exists();
    }

    /** @return bool true when deleted, false when deactivated because of her visits */
    public function remove(User $actor, User $member): bool
    {
        $blocked = self::removalBlockedBecause($actor, $member);
        if ($blocked !== null) {
            throw new TeamChangeRefused('member', $blocked);
        }
        if (self::hasVisits($member)) {
            $member->is_active = false;
            $member->save();

            return false;
        }
        $member->delete();

        return true;
    }

    /** Why a disabled person cannot be turned back on, or null: she takes a plan seat again. */
    public function reactivationBlockedBecause(User $actor): ?string
    {
        if ($actor->tenant !== null && ! $this->allowance->canAddStaff($actor->tenant)) {
            return $actor->tenant->plan->staffLimitMessage();
        }

        return null;
    }

    public function reactivate(User $actor, User $member): void
    {
        $blocked = $this->reactivationBlockedBecause($actor);
        if ($blocked !== null) {
            throw new TeamChangeRefused('member', $blocked);
        }
        $member->is_active = true;
        $member->save();
    }

    private function assertMayAssign(User $actor, TeamMemberData $data): void
    {
        if (! TeamPolicy::mayAssign($actor, $data->role, $data->salonId)) {
            throw new TeamChangeRefused('role', 'Nie możesz nadać tej roli w tym salonie.');
        }
    }

    /** The one-click demo logins must keep working for every visitor: same e-mail, role, salon, and active. */
    private function guardDemoAccount(User $member, TeamMemberData $data, bool $active): void
    {
        if ($member->is_demo && ($data->email !== $member->email || $data->role !== $member->role || $data->salonId !== $member->salon_id || ! $active)) {
            throw new TeamChangeRefused('email', 'To konto demo: e-mail, rola, salon i stan konta zostają bez zmian, żeby każdy mógł się nim zalogować. Imię i telefon możesz zmienić.');
        }
    }

    private function guardLastOwner(User $member, Role $role, bool $active): void
    {
        if ($member->role !== Role::Owner || ($role === Role::Owner && $active)) {
            return;
        }
        $otherOwners = User::query()->where('role', Role::Owner)->where('is_active', true)->whereKeyNot($member->id)->count();
        if ($otherOwners === 0) {
            throw new TeamChangeRefused('role', 'W sieci musi zostać co najmniej jedna aktywna właścicielka.');
        }
    }
}
