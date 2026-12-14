<?php

declare(strict_types=1);

namespace App\Features\Platform;

use App\Domain\Billing\PlatformMetrics;
use App\Domain\Billing\SubscriptionState;
use App\Domain\Billing\TenantSnapshot;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Laravel\Cashier\Subscription;

/** Reads every chain and its Cashier subscription for the operator dashboard. Runs in the panel's system mode. */
final class PlatformReport
{
    public function metrics(): PlatformMetrics
    {
        $today = CarbonImmutable::now();
        $snapshots = Tenant::query()->with('subscriptions')->get()
            ->map(fn (Tenant $tenant) => $this->snapshot($tenant, $today))
            ->values()->all();

        return new PlatformMetrics($snapshots, $today->toDateTimeImmutable());
    }

    public static function state(Tenant $tenant): SubscriptionState
    {
        $subscription = self::subscription($tenant);

        return SubscriptionState::fromStripe($subscription?->stripe_status, $tenant->trial_ends_at?->isFuture() ?? false);
    }

    private function snapshot(Tenant $tenant, CarbonImmutable $today): TenantSnapshot
    {
        $subscription = self::subscription($tenant);
        $trialEnds = $subscription->trial_ends_at ?? $tenant->trial_ends_at;

        return new TenantSnapshot(
            plan: $tenant->plan,
            state: self::state($tenant),
            createdAt: CarbonImmutable::parse($tenant->created_at ?? $today)->toDateTimeImmutable(),
            trialEndsAt: $trialEnds === null ? null : CarbonImmutable::parse($trialEnds)->toDateTimeImmutable(),
            endedAt: $subscription?->ends_at === null ? null : CarbonImmutable::parse($subscription->ends_at)->toDateTimeImmutable(),
        );
    }

    /** The chain's latest subscription; a chain has at most one "default" subscription at a time. */
    private static function subscription(Tenant $tenant): ?Subscription
    {
        /** @var Subscription|null */
        return $tenant->subscriptions->sortByDesc('created_at')->first();
    }
}
