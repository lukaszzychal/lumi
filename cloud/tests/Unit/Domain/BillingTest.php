<?php

use App\Domain\Billing\Plan;
use App\Domain\Billing\StripeKeyGuard;
use App\Domain\Billing\StripeSandboxState;

it('limits salons, staff and SMS per plan', function () {
    $start = Plan::Start->limits();

    expect($start->allowsAnotherSalon(0))->toBeTrue()
        ->and($start->allowsAnotherSalon(1))->toBeFalse()
        ->and(Plan::Chain->limits()->allowsAnotherSalon(3))->toBeTrue()
        ->and(Plan::Salon->limits()->allowsAnotherStaffMember(12))->toBeFalse()
        ->and($start->smsLeft(30))->toBe(70)
        ->and($start->smsLeft(500))->toBe(0);
});

it('fits a plan only when open salons and active staff are within its limits', function () {
    $salon = Plan::Salon->limits();

    expect($salon->fitsCurrentUse(salons: 2, staff: 12))->toBeTrue()
        ->and($salon->fitsCurrentUse(salons: 3, staff: 5))->toBeFalse()
        ->and($salon->fitsCurrentUse(salons: 1, staff: 13))->toBeFalse()
        ->and(Plan::Start->tooSmallMessage(salons: 3, staff: 16))
        ->toBe('Plan Start pozwala na 1 salon i 4 konta w zespole, a teraz masz otwarte salony: 3 i aktywne konta: 16. Zamknij salon albo wyłącz konta, zanim wybierzesz ten plan.')
        ->and(Plan::Salon->tooSmallMessage(salons: 3, staff: 16))->toStartWith('Plan Salon pozwala na 2 salony i 12 kont w zespole,');
});

it('orders plans from smallest to largest', function () {
    expect(Plan::Start->limits()->salons)->toBeLessThan(Plan::Salon->limits()->salons)
        ->and(Plan::Salon->limits()->salons)->toBeLessThan(Plan::Chain->limits()->salons)
        ->and(Plan::Start->monthlyPriceGrosze())->toBeLessThan(Plan::Chain->monthlyPriceGrosze());
});

it('accepts only Stripe test keys', function (?string $pk, ?string $sk, StripeSandboxState $state) {
    expect(StripeKeyGuard::state($pk, $sk))->toBe($state);
})->with([
    'none' => [null, '', StripeSandboxState::NotConfigured],
    'one missing' => ['pk_test_abc', '', StripeSandboxState::Incomplete],
    'test pair' => ['pk_test_abc', 'sk_test_abc', StripeSandboxState::Ready],
    'restricted test key' => ['pk_test_abc', 'rk_test_abc', StripeSandboxState::Ready],
    'live secret' => ['pk_test_abc', 'sk_live_abc', StripeSandboxState::RefusedLiveKey],
    'live publishable' => ['pk_live_abc', 'sk_test_abc', StripeSandboxState::RefusedLiveKey],
    'garbage' => ['hello', 'world', StripeSandboxState::RefusedLiveKey],
]);
