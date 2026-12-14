<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use DateTimeImmutable;

/**
 * Subscription numbers for the platform operator: recurring revenue, plans, trials and churn.
 * Pure calculation over snapshots; the panel's query adapter builds the snapshots from the database.
 */
final readonly class PlatformMetrics
{
    /** @param list<TenantSnapshot> $tenants */
    public function __construct(private array $tenants, private DateTimeImmutable $today) {}

    public function mrrGrosze(): int
    {
        return array_sum(array_map(fn (TenantSnapshot $t) => $t->plan->monthlyPriceGrosze(), $this->paying()));
    }

    public function arrGrosze(): int
    {
        return $this->mrrGrosze() * 12;
    }

    /** @return array<string, array{count: int, mrrGrosze: int}> keyed by plan value, in plan order */
    public function byPlan(): array
    {
        $rows = [];
        foreach (Plan::cases() as $plan) {
            $count = count(array_filter($this->paying(), fn (TenantSnapshot $t) => $t->plan === $plan));
            $rows[$plan->value] = ['count' => $count, 'mrrGrosze' => $count * $plan->monthlyPriceGrosze()];
        }

        return $rows;
    }

    public function trialsRunning(): int
    {
        return count(array_filter($this->tenants, fn (TenantSnapshot $t) => $t->state === SubscriptionState::Trialing));
    }

    /**
     * Of the trials that have ended, how many became paying. Chains that paid without a trial are left out.
     *
     * @return array{converted: int, ended: int, rate: float|null}
     */
    public function trialConversion(): array
    {
        $ended = array_filter($this->tenants, fn (TenantSnapshot $t) => $t->trialEndsAt !== null && $t->trialEndsAt <= $this->today);
        $converted = count(array_filter($ended, fn (TenantSnapshot $t) => $t->state->isPaying()));

        return ['converted' => $converted, 'ended' => count($ended), 'rate' => $ended === [] ? null : $converted / count($ended)];
    }

    /**
     * Subscriptions that ended in the last 30 days, and their share of everyone who was paying 30 days ago.
     *
     * @return array{canceled: int, rate: float|null}
     */
    public function churnLast30Days(): array
    {
        $since = $this->today->modify('-30 days');
        $canceled = count(array_filter($this->tenants, fn (TenantSnapshot $t) => $t->state === SubscriptionState::Canceled
            && $t->endedAt !== null && $t->endedAt >= $since));
        $base = count($this->paying()) + $canceled;

        return ['canceled' => $canceled, 'rate' => $base === 0 ? null : $canceled / $base];
    }

    /** @return array<string, int> "Y-m" => new chains, the last $months months, oldest first */
    public function newTenantsPerMonth(int $months): array
    {
        $series = [];
        $first = $this->today->modify('first day of this month');
        for ($i = $months - 1; $i >= 0; $i--) {
            $series[$first->modify("-{$i} months")->format('Y-m')] = 0;
        }
        foreach ($this->tenants as $tenant) {
            $month = $tenant->createdAt->format('Y-m');
            if (array_key_exists($month, $series)) {
                $series[$month]++;
            }
        }

        return $series;
    }

    /** @return list<TenantSnapshot> */
    private function paying(): array
    {
        return array_values(array_filter($this->tenants, fn (TenantSnapshot $t) => $t->state->isPaying()));
    }
}
