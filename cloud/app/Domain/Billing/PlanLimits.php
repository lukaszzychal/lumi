<?php

declare(strict_types=1);

namespace App\Domain\Billing;

final readonly class PlanLimits
{
    public function __construct(
        public int $salons,
        public int $staff,
        public int $smsPerMonth,
    ) {}

    public function allowsAnotherSalon(int $currentSalons): bool
    {
        return $currentSalons < $this->salons;
    }

    public function allowsAnotherStaffMember(int $currentStaff): bool
    {
        return $currentStaff < $this->staff;
    }

    /** SMS are left out on purpose: the monthly count starts again, salons and accounts do not. */
    public function fitsCurrentUse(int $salons, int $staff): bool
    {
        return $salons <= $this->salons && $staff <= $this->staff;
    }

    public function smsLeft(int $sentThisMonth): int
    {
        return max(0, $this->smsPerMonth - $sentThisMonth);
    }
}
