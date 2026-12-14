<?php

use Tests\Support\DemoChain;

it('tells the owner in plain words that plan changes are off, with a short note for the admin', function () {
    $c = DemoChain::create();

    $this->actingAs($c->owner)->get('/abonament')->assertInertia(fn ($page) => $page
        ->where('sandbox.ready', false)
        ->where('sandbox.message', 'Zmiana planu jest w tym demo wyłączona; plan i limity działają normalnie.')
        ->where('sandbox.adminNote', fn ($note) => str_starts_with($note, 'Dla administratora:'))
        ->where('plans.0.canCheckout', false));
});

it('offers checkout and only notes missing prices once test keys are set', function () {
    config(['cashier.key' => 'pk_test_x', 'cashier.secret' => 'sk_test_x', 'lumi.stripe_prices' => ['start' => 'price_a', 'salon' => 'price_b', 'siec' => null]]);
    $c = DemoChain::create();

    $this->actingAs($c->owner)->get('/abonament')->assertInertia(fn ($page) => $page
        ->where('sandbox.ready', true)
        ->where('plans.0.canCheckout', true)
        ->where('plans.2.canCheckout', false)
        ->where('sandbox.adminNote', fn ($note) => str_contains($note, 'make stripe-prices')));
});

it('does not offer a plan smaller than what the chain already uses', function () {
    config(['cashier.key' => 'pk_test_x', 'cashier.secret' => 'sk_test_x', 'lumi.stripe_prices' => ['start' => 'price_a', 'salon' => 'price_b', 'siec' => 'price_c']]);
    $c = DemoChain::create();

    $this->actingAs($c->owner)->get('/abonament')->assertInertia(fn ($page) => $page
        ->where('plans.0.value', 'start')
        ->where('plans.0.blockedBecause', fn ($reason) => str_starts_with($reason, 'Plan Start pozwala na 1 salon i 4 konta'))
        ->where('plans.1.blockedBecause', null));

    $this->actingAs($c->owner)->from('/abonament')->post('/abonament/checkout', ['plan' => 'start'])
        ->assertRedirect('/abonament')
        ->assertSessionHas('error', fn ($error) => str_starts_with($error, 'Plan Start pozwala'));
});

it('lets a chain on trial pay for its current plan but not buy it twice once subscribed', function () {
    config(['cashier.key' => 'pk_test_x', 'cashier.secret' => 'sk_test_x', 'lumi.stripe_prices' => ['start' => 'price_a', 'salon' => 'price_b', 'siec' => 'price_c']]);
    $c = DemoChain::create();

    $this->actingAs($c->owner)->get('/abonament')->assertInertia(fn ($page) => $page->where('hasActiveSubscription', false));

    $c->tenant->subscriptions()->create(['type' => 'default', 'stripe_id' => 'sub_test', 'stripe_status' => 'active', 'stripe_price' => 'price_c', 'quantity' => 1]);

    $owner = $c->owner->fresh();
    $this->actingAs($owner)->get('/abonament')->assertInertia(fn ($page) => $page->where('hasActiveSubscription', true));
    $this->actingAs($owner)->from('/abonament')->post('/abonament/checkout', ['plan' => 'siec'])
        ->assertRedirect('/abonament')
        ->assertSessionHas('error', 'To już jest Twój plan.');
});
