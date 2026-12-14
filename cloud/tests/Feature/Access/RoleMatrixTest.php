<?php

use App\Domain\Access\Role;
use App\Models\Appointment;
use App\Models\SalonService;
use App\Models\User;
use App\Tenancy\TenantContext;
use Tests\Support\DemoChain;

/**
 * Who may open which screen. 200 = allowed, 403 = refused, 302 = sent elsewhere (stylists go to "Mój dzień").
 * Order of roles: owner, manager, stylist, reception.
 */
dataset('screens', [
    '/' => ['/', [200, 200, 302, 200]],
    '/kalendarz' => ['/kalendarz', [200, 200, 403, 200]],
    '/moj-dzien' => ['/moj-dzien', [403, 403, 200, 403]],
    '/wizyty/nowa' => ['/wizyty/nowa', [200, 200, 403, 200]],
    '/klienci' => ['/klienci', [200, 200, 403, 200]],
    '/magazyn' => ['/magazyn', [200, 200, 403, 403]],
    '/raporty' => ['/raporty', [200, 200, 403, 403]],
    '/raporty/eksporty' => ['/raporty/eksporty', [200, 200, 403, 403]],
    '/uslugi' => ['/uslugi', [200, 200, 403, 403]],
    '/zespol' => ['/zespol', [200, 200, 403, 403]],
    '/salony' => ['/salony', [200, 200, 403, 403]],
    '/sms' => ['/sms', [200, 200, 403, 200]],
    '/abonament' => ['/abonament', [200, 403, 403, 403]],
    '/powiadomienia' => ['/powiadomienia', [200, 200, 200, 200]],
]);

it('opens each screen only for the right roles', function (string $uri, array $expected) {
    $chain = DemoChain::create();
    $roles = [Role::Owner, Role::Manager, Role::Stylist, Role::Reception];

    $actual = array_map(fn (Role $role) => $this->actingAs($chain->user($role))->get($uri)->status(), $roles);

    expect($actual)->toBe($expected);
})->with('screens');

it('sends guests to the login page', function () {
    $this->get('/kalendarz')->assertRedirect('/logowanie');
});

it('keeps a manager in her own salon', function () {
    $c = DemoChain::create();
    $foreignVisit = app(TenantContext::class)->runAs($c->tenant, fn () => Appointment::factory()
        ->visit(SalonService::query()->where('salon_id', $c->otherSalon->id)->firstOrFail(), $c->otherStylist, $c->client, now()->addDays(2)->setTime(10, 0)->toImmutable())->create());

    $this->actingAs($c->manager)->get("/wizyty/{$foreignVisit->id}")->assertForbidden();
    $this->actingAs($c->reception)->post("/wizyty/{$foreignVisit->id}/wynik", ['status' => 'cancelled'])->assertForbidden();
    $this->actingAs($c->owner)->get("/wizyty/{$foreignVisit->id}")->assertOk();
});

it('lets a stylist see and close only her own visits', function () {
    $c = DemoChain::create();
    [$own, $other] = app(TenantContext::class)->runAs($c->tenant, function () use ($c) {
        $colleague = User::factory()->inSalon($c->salon, Role::Stylist)->create();
        $start = now()->addHour()->startOfHour()->toImmutable();

        return [
            Appointment::factory()->visit($c->offer, $c->stylist, $c->client, $start)->create(),
            Appointment::factory()->visit($c->offer, $colleague, $c->client, $start)->create(),
        ];
    });

    $this->actingAs($c->stylist)->get("/wizyty/{$own->id}")->assertOk();
    $this->actingAs($c->stylist)->get("/wizyty/{$other->id}")->assertForbidden();
    $this->actingAs($c->stylist)->post("/wizyty/{$own->id}/wynik", ['status' => 'cancelled'])->assertForbidden();
    $this->actingAs($c->stylist)->post("/wizyty/{$own->id}/wynik", ['status' => 'completed'])->assertSessionHas('success');
});

it('lets a manager add a stylist to her salon but not a manager or someone elsewhere', function () {
    $c = DemoChain::create();

    $this->actingAs($c->manager)->post('/zespol', ['name' => 'Ola Nowa', 'email' => 'ola@example.test', 'role' => 'stylist', 'salon_id' => $c->salon->id])->assertSessionHas('success');
    $this->actingAs($c->manager)->post('/zespol', ['name' => 'Ewa Nowa', 'email' => 'ewa@example.test', 'role' => 'manager', 'salon_id' => $c->salon->id])->assertSessionHasErrors('role');
    $this->actingAs($c->manager)->post('/zespol', ['name' => 'Iza Nowa', 'email' => 'iza@example.test', 'role' => 'stylist', 'salon_id' => $c->otherSalon->id])->assertSessionHasErrors('role');
});

it('limits price changes to the owner and the salon\'s manager', function () {
    $c = DemoChain::create();
    $foreignOffer = app(TenantContext::class)->runAs($c->tenant, fn () => SalonService::query()->where('salon_id', $c->otherSalon->id)->firstOrFail());

    $this->actingAs($c->manager)->put("/uslugi/{$c->offer->id}", ['price_zl' => 180, 'minutes' => 75])->assertSessionHas('success');
    $this->actingAs($c->manager)->put("/uslugi/{$foreignOffer->id}", ['price_zl' => 1, 'minutes' => 15])->assertForbidden();
    $this->actingAs($c->reception)->put("/uslugi/{$c->offer->id}", ['price_zl' => 1, 'minutes' => 15])->assertForbidden();

    $offer = app(TenantContext::class)->runAs($c->tenant, fn () => $c->offer->fresh());
    expect($offer->price_grosz)->toBe(18000)->and($offer->duration_minutes)->toBe(75);
});

it('builds each role\'s menu from the abilities that guard the routes', function (Role $role, array $labels) {
    $c = DemoChain::create();
    $home = $role === Role::Stylist ? '/moj-dzien' : '/';

    $this->actingAs($c->user($role))->get($home)->assertInertia(fn ($page) => $page->where('nav', fn ($nav) => collect($nav)->pluck('label')->all() === $labels));
})->with([
    'owner' => [Role::Owner, ['Pulpit', 'Kalendarz', 'Klienci', 'Magazyn', 'Raporty', 'SMS', 'Usługi', 'Zespół', 'Salony', 'Abonament']],
    'manager' => [Role::Manager, ['Pulpit', 'Kalendarz', 'Klienci', 'Magazyn', 'Raporty', 'SMS', 'Usługi', 'Zespół', 'Salon']],
    'stylist' => [Role::Stylist, ['Mój dzień']],
    'reception' => [Role::Reception, ['Pulpit', 'Kalendarz', 'Klienci', 'SMS']],
]);
