<?php

use App\Features\Platform\PlatformReport;
use App\Models\User;
use App\Tenancy\TenantContext;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    app(TenantContext::class)->enterSystemMode();
});

it('computes the operator numbers from the seeded subscriptions', function () {
    $metrics = app(PlatformReport::class)->metrics();

    // Paying: three Salon (one past due), two Start, two Sieć
    expect($metrics->mrrGrosze())->toBe(3 * 24900 + 2 * 9900 + 2 * 69000)
        ->and($metrics->byPlan()['siec'])->toBe(['count' => 2, 'mrrGrosze' => 138000])
        // Two trials with a subscription plus the two demo chains on their free trial
        ->and($metrics->trialsRunning())->toBe(4)
        ->and($metrics->trialConversion())->toBe(['converted' => 7, 'ended' => 10, 'rate' => 0.7])
        ->and($metrics->churnLast30Days())->toBe(['canceled' => 1, 'rate' => 1 / 8]);
});

it('shows the dashboard widgets to the platform account', function () {
    $admin = User::query()->where('is_platform_admin', true)->firstOrFail();

    $this->actingAs($admin)->get('/admin')->assertOk()
        ->assertSee('Przychody i abonamenty')
        ->assertSee('Płacące abonamenty według planu')
        ->assertSee('Nowe sieci w miesiącu')
        ->assertSee('Użycie planów');
});
