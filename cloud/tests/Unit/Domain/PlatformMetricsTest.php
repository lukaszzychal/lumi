<?php

use App\Domain\Billing\Plan;
use App\Domain\Billing\PlatformMetrics;
use App\Domain\Billing\SubscriptionState;
use App\Domain\Billing\TenantSnapshot;

function chain(Plan $plan, SubscriptionState $state, string $created = '2026-10-01', ?string $trialEnds = null, ?string $endedAt = null): TenantSnapshot
{
    return new TenantSnapshot(
        plan: $plan,
        state: $state,
        createdAt: new DateTimeImmutable($created),
        trialEndsAt: $trialEnds === null ? null : new DateTimeImmutable($trialEnds),
        endedAt: $endedAt === null ? null : new DateTimeImmutable($endedAt),
    );
}

beforeEach(fn () => $this->today = new DateTimeImmutable('2026-12-13'));

it('counts only paying subscriptions in MRR and ARR', function () {
    // Given two paying chains, a trial and a cancelled one
    $metrics = new PlatformMetrics([
        chain(Plan::Chain, SubscriptionState::Active),
        chain(Plan::Start, SubscriptionState::PastDue),
        chain(Plan::Salon, SubscriptionState::Trialing, trialEnds: '2026-12-20'),
        chain(Plan::Salon, SubscriptionState::Canceled, endedAt: '2026-12-01'),
    ], $this->today);

    // Then MRR is 690 + 99 zł, ARR twelve times that
    expect($metrics->mrrGrosze())->toBe(69000 + 9900)
        ->and($metrics->arrGrosze())->toBe((69000 + 9900) * 12);
});

it('breaks paying subscriptions down by plan with counts and revenue', function () {
    $metrics = new PlatformMetrics([
        chain(Plan::Salon, SubscriptionState::Active),
        chain(Plan::Salon, SubscriptionState::Active),
        chain(Plan::Chain, SubscriptionState::Active),
        chain(Plan::Start, SubscriptionState::Trialing, trialEnds: '2026-12-20'),
    ], $this->today);

    expect($metrics->byPlan())->toBe([
        'start' => ['count' => 0, 'mrrGrosze' => 0],
        'salon' => ['count' => 2, 'mrrGrosze' => 49800],
        'siec' => ['count' => 1, 'mrrGrosze' => 69000],
    ]);
});

it('measures trials and how many finished trials became paying', function () {
    $metrics = new PlatformMetrics([
        chain(Plan::Start, SubscriptionState::Trialing, trialEnds: '2026-12-20'),
        chain(Plan::Salon, SubscriptionState::Active, trialEnds: '2026-11-01'),
        chain(Plan::Salon, SubscriptionState::Active, trialEnds: '2026-10-15'),
        chain(Plan::Start, SubscriptionState::None, trialEnds: '2026-11-20'),
        chain(Plan::Chain, SubscriptionState::Active), // paid without a trial: not part of the conversion
    ], $this->today);

    expect($metrics->trialsRunning())->toBe(1)
        ->and($metrics->trialConversion())->toBe(['converted' => 2, 'ended' => 3, 'rate' => 2 / 3]);
});

it('has no conversion rate before any trial has ended', function () {
    $metrics = new PlatformMetrics([chain(Plan::Start, SubscriptionState::Trialing, trialEnds: '2026-12-20')], $this->today);

    expect($metrics->trialConversion())->toBe(['converted' => 0, 'ended' => 0, 'rate' => null]);
});

it('counts cancellations of the last 30 days and the churn rate', function () {
    $metrics = new PlatformMetrics([
        chain(Plan::Salon, SubscriptionState::Canceled, endedAt: '2026-12-01'),
        chain(Plan::Start, SubscriptionState::Canceled, endedAt: '2026-10-01'), // older than 30 days
        chain(Plan::Chain, SubscriptionState::Active),
        chain(Plan::Salon, SubscriptionState::Active),
        chain(Plan::Salon, SubscriptionState::Active),
    ], $this->today);

    // 1 lost out of the 4 that were paying 30 days ago (3 still paying + 1 lost)
    expect($metrics->churnLast30Days())->toBe(['canceled' => 1, 'rate' => 1 / 4]);
});

it('counts new chains per month for the last six months, oldest first, empty months included', function () {
    $metrics = new PlatformMetrics([
        chain(Plan::Start, SubscriptionState::Active, created: '2026-12-02'),
        chain(Plan::Start, SubscriptionState::Active, created: '2026-12-10'),
        chain(Plan::Salon, SubscriptionState::Active, created: '2026-10-31'),
        chain(Plan::Salon, SubscriptionState::Active, created: '2026-03-01'), // outside the window
    ], $this->today);

    expect($metrics->newTenantsPerMonth(6))->toBe([
        '2026-07' => 0, '2026-08' => 0, '2026-09' => 0, '2026-10' => 1, '2026-11' => 0, '2026-12' => 2,
    ]);
});

it('reads the state from Stripe, or from the free trial when there is no subscription', function (?string $stripe, bool $onTrial, SubscriptionState $expected) {
    expect(SubscriptionState::fromStripe($stripe, $onTrial))->toBe($expected);
})->with([
    ['active', false, SubscriptionState::Active],
    ['trialing', false, SubscriptionState::Trialing],
    ['past_due', false, SubscriptionState::PastDue],
    ['canceled', false, SubscriptionState::Canceled],
    [null, true, SubscriptionState::Trialing],
    [null, false, SubscriptionState::None],
]);
