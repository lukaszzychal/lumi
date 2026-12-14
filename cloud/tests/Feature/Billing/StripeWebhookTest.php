<?php

use App\Domain\Billing\Plan;
use App\Tenancy\TenantContext;
use Tests\Support\DemoChain;

const WEBHOOK_SECRET = 'whsec_test_suite_secret';

function signedWebhook(array $payload, string $secret = WEBHOOK_SECRET): array
{
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $time = time();
    $signature = hash_hmac('sha256', "{$time}.{$body}", $secret);

    return [$body, ['HTTP_STRIPE_SIGNATURE' => "t={$time},v1={$signature}", 'CONTENT_TYPE' => 'application/json']];
}

function subscriptionEvent(string $type, string $customer, string $price, string $status = 'active'): array
{
    return [
        'id' => 'evt_test_1',
        'type' => $type,
        'data' => ['object' => [
            'id' => 'sub_test_1',
            'customer' => $customer,
            'status' => $status,
            'metadata' => [],
            'cancel_at_period_end' => false,
            'items' => ['data' => [[
                'id' => 'si_test_1',
                'quantity' => 1,
                'price' => ['id' => $price, 'product' => 'prod_test_1'],
            ]]],
        ]],
    ];
}

beforeEach(function () {
    config(['lumi.stripe_prices.salon' => 'price_test_salon', 'lumi.stripe_prices.siec' => 'price_test_siec']);
    $this->chain = DemoChain::create(Plan::Start);
    app(TenantContext::class)->runAsSystem(fn () => $this->chain->tenant->forceFill(['stripe_id' => 'cus_test_1'])->save());
});

it('stores the subscription and switches the plan on a signed event', function () {
    [$body, $headers] = signedWebhook(subscriptionEvent('customer.subscription.created', 'cus_test_1', 'price_test_salon'));

    $this->call('POST', '/stripe/webhook', [], [], [], $headers, $body)->assertOk();

    $tenant = $this->chain->tenant->fresh();
    expect($tenant->plan)->toBe(Plan::Salon)
        ->and($tenant->subscriptions()->count())->toBe(1);
});

it('ignores a subscription event without a customer instead of matching chains that have none', function () {
    $other = DemoChain::create(Plan::Start);
    $event = subscriptionEvent('customer.subscription.updated', 'cus_test_1', 'price_test_siec');
    $event['data']['object']['customer'] = null;
    [$body, $headers] = signedWebhook($event);

    $this->call('POST', '/stripe/webhook', [], [], [], $headers, $body)->assertOk();

    expect($other->tenant->fresh()->plan)->toBe(Plan::Start)
        ->and($this->chain->tenant->fresh()->plan)->toBe(Plan::Start);
});

it('rejects an event with a wrong signature and changes nothing', function () {
    [$body, $headers] = signedWebhook(subscriptionEvent('customer.subscription.created', 'cus_test_1', 'price_test_siec'), 'whsec_forged');

    $this->call('POST', '/stripe/webhook', [], [], [], $headers, $body)->assertForbidden();

    expect($this->chain->tenant->fresh()->plan)->toBe(Plan::Start);
});

it('refuses webhooks when no signing secret is configured', function () {
    config(['cashier.webhook.secret' => null]);
    [$body, $headers] = signedWebhook(subscriptionEvent('customer.subscription.created', 'cus_test_1', 'price_test_siec'));

    $this->call('POST', '/stripe/webhook', [], [], [], $headers, $body)->assertForbidden();
});

it('turns the endpoint off when a live key is configured', function () {
    config(['cashier.key' => 'pk_live_x', 'cashier.secret' => 'sk_live_x']);
    [$body, $headers] = signedWebhook(subscriptionEvent('customer.subscription.created', 'cus_test_1', 'price_test_siec'));

    $this->call('POST', '/stripe/webhook', [], [], [], $headers, $body)->assertForbidden();
    expect($this->chain->tenant->fresh()->plan)->toBe(Plan::Start);
});

it('shows the billing screen without keys and explains the sandbox state', function () {
    $this->actingAs($this->chain->owner)->get('/abonament')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Billing/Show', false)
            ->where('sandbox.ready', false)
            ->where('sandbox.state', 'not_configured')
            ->where('plan', 'start'));
});

it('lets only the owner open billing', function () {
    $this->actingAs($this->chain->manager)->get('/abonament')->assertForbidden();
    $this->actingAs($this->chain->manager)->post('/abonament/checkout', ['plan' => 'siec'])->assertForbidden();
});

it('enforces plan limits for salons and staff', function () {
    // Start allows one salon; the test chain already has two (seeded before the downgrade), so a third is refused.
    $this->actingAs($this->chain->owner)
        ->post('/salony', ['name' => 'Trzeci', 'street' => 'Prosta 1', 'city' => 'Warszawa', 'phone' => '22 000 00 00'])
        ->assertForbidden();
    $this->actingAs($this->chain->owner)
        ->post('/zespol', ['name' => 'Nowa Osoba', 'email' => 'nowa@example.test', 'role' => 'stylist', 'salon_id' => $this->chain->salon->id])
        ->assertForbidden();
});
