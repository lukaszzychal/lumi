<?php

declare(strict_types=1);

namespace App\Features\Billing;

use App\Domain\Billing\Plan;
use App\Features\Messaging\SmsOutbox;
use App\Models\Salon;
use App\Models\Tenant;
use App\Models\User;

/** Current usage of a chain against its plan's limits. Reads are tenant-scoped. */
final class PlanAllowance
{
    public function salons(Tenant $tenant): int
    {
        return Salon::query()->open()->where('tenant_id', $tenant->id)->count();
    }

    public function staff(Tenant $tenant): int
    {
        // Inactive people keep their history but do not use a seat of the plan.
        return User::query()->where('tenant_id', $tenant->id)->where('is_active', true)->count();
    }

    public function canAddSalon(Tenant $tenant): bool
    {
        return $tenant->plan->limits()->allowsAnotherSalon($this->salons($tenant));
    }

    public function canAddStaff(Tenant $tenant): bool
    {
        return $tenant->plan->limits()->allowsAnotherStaffMember($this->staff($tenant));
    }

    /** Why the chain cannot move to this plan now, or null when its salons and team fit. */
    public function whyPlanDoesNotFit(Tenant $tenant, Plan $plan): ?string
    {
        $salons = $this->salons($tenant);
        $staff = $this->staff($tenant);

        return $plan->limits()->fitsCurrentUse($salons, $staff) ? null : $plan->tooSmallMessage($salons, $staff);
    }

    /** @return array{salons: array{used: int, limit: int}, staff: array{used: int, limit: int}, sms: array{used: int, limit: int}} */
    public function usage(Tenant $tenant): array
    {
        $limits = $tenant->plan->limits();

        return [
            'salons' => ['used' => $this->salons($tenant), 'limit' => $limits->salons],
            'staff' => ['used' => $this->staff($tenant), 'limit' => $limits->staff],
            'sms' => ['used' => SmsOutbox::partsUsedThisMonth($tenant->id), 'limit' => $limits->smsPerMonth],
        ];
    }
}
