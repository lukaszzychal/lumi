<?php

use App\Models\Appointment;
use App\Models\ReportExport;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Route;
use Tests\Support\DemoChain;

/**
 * Every route that takes an id is called by the owner of chain A with ids of chain B.
 * The answer must be 404 (not 403), so chain A cannot even learn that the id exists.
 */
function foreignIds(DemoChain $b): array
{
    return app(TenantContext::class)->runAs($b->tenant, function () use ($b): array {
        $visit = Appointment::factory()->visit($b->offer, $b->stylist, $b->client, now()->addDays(2)->setTime(10, 0)->toImmutable())->create();
        $export = ReportExport::create(['user_id' => $b->owner->id, 'kind' => 'visits', 'period_from' => '2026-12-01', 'period_to' => '2026-12-07', 'status' => 'ready', 'path' => 'exports/x.csv']);

        $category = ServiceCategory::query()->firstOrFail();

        return ['category' => $category->id, 'appointment' => $visit->id, 'client' => $b->client->id, 'product' => $b->product->id, 'offer' => $b->offer->id, 'export' => $export->id,
            'service' => $b->offer->service_id, 'member' => $b->stylist->id, 'salon' => $b->salon->id];
    });
}

/** [method, uri, payload] for every route with a model parameter; the test below fails if one is missing. */
function parameterisedRoutes(array $ids, DemoChain $a): array
{
    return [
        ['GET', "/wizyty/{$ids['appointment']}", []],
        ['PUT', "/wizyty/{$ids['appointment']}", ['stylist_id' => $a->stylist->id, 'date' => now()->addDays(3)->format('Y-m-d'), 'time' => '10:00']],
        ['POST', "/wizyty/{$ids['appointment']}/wynik", ['status' => 'cancelled']],
        ['GET', "/klienci/{$ids['client']}", []],
        ['PUT', "/klienci/{$ids['client']}", ['salon_id' => $a->salon->id, 'first_name' => 'X', 'last_name' => 'Y']],
        ['GET', "/magazyn/produkty/{$ids['product']}", []],
        ['PUT', "/uslugi/{$ids['offer']}", ['price_zl' => 1, 'minutes' => 15]],
        ['PUT', "/uslugi/katalog/{$ids['service']}", ['name' => 'X', 'category' => 'Y', 'archived' => true]],
        ['PUT', "/zespol/{$ids['member']}", ['name' => 'X', 'email' => 'x@example.com', 'role' => 'stylist', 'salon_id' => $a->salon->id]],
        ['PUT', "/salony/{$ids['salon']}", ['name' => 'X']],
        ['GET', "/raporty/eksporty/{$ids['export']}/pobierz", []],
        ['DELETE', "/raporty/eksporty/{$ids['export']}", []],
        ['DELETE', "/wizyty/{$ids['appointment']}", []],
        ['DELETE', "/klienci/{$ids['client']}", []],
        ['PUT', "/magazyn/produkty/{$ids['product']}", ['name' => 'X', 'brand' => 'X', 'sku' => 'X', 'category' => 'X', 'unit' => 'ml', 'unit_cost_zl' => 1]],
        ['PUT', "/magazyn/produkty/{$ids['product']}/progi", ['thresholds' => [$a->salon->id => 1]]],
        ['DELETE', "/magazyn/produkty/{$ids['product']}", []],
        ['POST', "/magazyn/produkty/{$ids['product']}/przywroc", []],
        ['DELETE', "/uslugi/{$ids['offer']}", []],
        ['DELETE', "/uslugi/katalog/{$ids['service']}", []],
        ['PUT', "/uslugi/kategorie/{$ids['category']}", ['name' => 'X']],
        ['DELETE', "/uslugi/kategorie/{$ids['category']}", []],
        ['DELETE', "/zespol/{$ids['member']}", []],
        ['POST', "/zespol/{$ids['member']}/wlacz", []],
        ['DELETE', "/salony/{$ids['salon']}", []],
        ['POST', "/salony/{$ids['salon']}/otworz", []],
    ];
}

it('answers 404 to chain A for every id of chain B', function () {
    $a = DemoChain::create();
    $b = DemoChain::create();
    $calls = parameterisedRoutes(foreignIds($b), $a);

    foreach ($calls as [$method, $uri, $payload]) {
        $this->actingAs($a->owner)->call($method, $uri, $payload)->assertNotFound();
    }

    // Nothing of chain B changed.
    $visit = app(TenantContext::class)->runAs($b->tenant, fn () => Appointment::query()->sole());
    expect($visit->status->value)->toBe('booked');
});

it('covers every route that has a parameter', function () {
    $a = DemoChain::create();
    $covered = collect(parameterisedRoutes(array_fill_keys(['category', 'appointment', 'client', 'product', 'offer', 'export', 'service', 'member', 'salon'], 1), $a))
        ->map(fn ($call) => $call[0].' '.preg_replace('/\d+/', '{}', $call[1]))
        ->unique()->sort()->values()->all();

    $actual = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => str_contains($r->uri(), '{') && ! str_starts_with($r->uri(), 'admin') && ! str_starts_with($r->uri(), 'livewire') && ! str_starts_with($r->uri(), 'filament') && ! str_starts_with($r->uri(), 'demo/') && ! str_starts_with($r->uri(), 'storage'))
        ->flatMap(fn ($r) => collect($r->methods())->reject(fn ($m) => $m === 'HEAD')->map(fn ($m) => $m.' /'.preg_replace('/\{[^}]+\}/', '{}', $r->uri())))
        ->unique()->sort()->values()->all();

    expect($covered)->toBe($actual);
});

it('filters salon query parameters by chain too', function () {
    $a = DemoChain::create();
    $b = DemoChain::create();

    $this->actingAs($a->owner)->get('/kalendarz?salon='.$b->salon->id)->assertNotFound();
    $this->actingAs($a->owner)->post('/magazyn/ruchy', ['kind' => 'delivery', 'salon_id' => $b->salon->id, 'product_id' => $a->product->id, 'quantity' => 1])
        ->assertSessionHasErrors('salon_id');
    $this->actingAs($a->reception)->post('/wizyty', [
        'salon_service_id' => $b->offer->id, 'stylist_id' => $b->stylist->id, 'client_id' => $b->client->id,
        'date' => now()->addDays(2)->format('Y-m-d'), 'time' => '10:00',
    ])->assertSessionHasErrors(['salon_service_id', 'stylist_id', 'client_id']);
});

it('does not let a platform admin into the tenant app, nor a member into /admin', function () {
    $a = DemoChain::create();
    $admin = User::factory()->platformAdmin()->create();

    $this->actingAs($admin)->get('/kalendarz')->assertRedirect('/admin');
    $this->actingAs($a->owner)->get('/admin')->assertRedirect('/logowanie');
});

it('shows the platform panel to a read-only demo admin who cannot edit a demo chain', function () {
    $a = DemoChain::create();
    $admin = User::factory()->platformAdmin()->create(['is_demo' => true]);

    $this->actingAs($admin)->get('/admin/tenants')->assertOk()->assertSee($a->tenant->name);
    $this->actingAs($admin)->get("/admin/tenants/{$a->tenant->id}")->assertOk();
    $this->actingAs($admin)->get("/admin/tenants/{$a->tenant->id}/edit")->assertForbidden();
});
