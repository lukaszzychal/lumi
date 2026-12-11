<?php

use Tests\Support\DemoChain;

it('tells the owner in plain words that plan changes are off, with a short note for the admin', function () {
    $c = DemoChain::create();

    $this->actingAs($c->owner)->get('/abonament')->assertInertia(fn ($page) => $page
        ->where('sandbox.ready', false)
        ->where('sandbox.message', 'Zmiana planu jest w tym demo wyłączona. Twój plan, limity i ich wykorzystanie działają normalnie.')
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
