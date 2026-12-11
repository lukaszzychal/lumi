<?php

use App\Models\Appointment;
use App\Models\SalonService;
use App\Models\Service;
use App\Tenancy\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Tests\Support\DemoChain;

beforeEach(function () {
    Mail::fake();
    $this->chain = DemoChain::create();
});

function offersIn(int $salonId): Collection
{
    return SalonService::query()->withoutGlobalScopes()->where('salon_id', $salonId)->get();
}

it('lets the owner add a brand-new service to a salon', function () {
    $c = $this->chain;

    $this->actingAs($c->owner)->post('/uslugi', ['salon_id' => $c->otherSalon->id, 'name' => 'Laminacja brwi', 'category' => 'Pielęgnacja', 'price_zl' => 120, 'minutes' => 45])
        ->assertRedirect('/uslugi?salon='.$c->otherSalon->id)->assertSessionHasNoErrors();

    $service = Service::query()->withoutGlobalScopes()->where('name', 'Laminacja brwi')->sole();
    expect($service->tenant_id)->toBe($c->tenant->id)
        ->and(offersIn($c->otherSalon->id)->firstWhere('service_id', $service->id)->price_grosz)->toBe(12000);
});

it('lets a manager add an existing catalogue service to her own salon only', function () {
    $c = $this->chain;
    $service = app(TenantContext::class)->runAs($c->tenant, fn () => Service::create(['name' => 'Grzywka', 'category' => 'Strzyżenie']));

    $this->actingAs($c->manager)->post('/uslugi', ['salon_id' => $c->salon->id, 'service_id' => $service->id, 'price_zl' => 30, 'minutes' => 15])->assertSessionHasNoErrors();
    $this->actingAs($c->manager)->post('/uslugi', ['salon_id' => $c->otherSalon->id, 'service_id' => $service->id, 'price_zl' => 30, 'minutes' => 15])->assertForbidden();
    $this->actingAs($c->reception)->post('/uslugi', ['salon_id' => $c->salon->id, 'name' => 'X', 'category' => 'Y', 'price_zl' => 30, 'minutes' => 15])->assertForbidden();

    expect(offersIn($c->salon->id)->pluck('service_id'))->toContain($service->id);
});

it('validates price, duration and duplicates with Polish messages', function () {
    $c = $this->chain;

    $this->actingAs($c->owner)->post('/uslugi', ['salon_id' => $c->salon->id, 'service_id' => $c->offer->service_id, 'price_zl' => -5, 'minutes' => 20])
        ->assertSessionHasErrors(['price_zl' => 'Cena nie może być ujemna.', 'minutes' => 'Czas trwania co 15 minut.']);
    $this->actingAs($c->owner)->post('/uslugi', ['salon_id' => $c->salon->id, 'service_id' => $c->offer->service_id, 'price_zl' => 50, 'minutes' => 30])
        ->assertSessionHasErrors(['service_id' => 'Ten salon ma już tę usługę.']);
    $this->actingAs($c->owner)->post('/uslugi', ['salon_id' => $c->salon->id, 'name' => $c->offer->service->name, 'category' => 'X', 'price_zl' => 50, 'minutes' => 30])
        ->assertSessionHasErrors(['name' => 'Usługa o tej nazwie już jest w katalogu.']);
});

it('archives a service for the whole chain while past visits keep it', function () {
    $c = $this->chain;
    $visit = app(TenantContext::class)->runAs($c->tenant, fn () => Appointment::factory()->visit($c->offer, $c->stylist, $c->client, now()->subDays(3)->setTime(10, 0)->toImmutable())->create());
    $service = $c->offer->service;

    $this->actingAs($c->manager)->put("/uslugi/katalog/{$service->id}", ['name' => $service->name, 'category' => $service->category, 'archived' => true])->assertForbidden();
    $this->actingAs($c->owner)->put("/uslugi/katalog/{$service->id}", ['name' => $service->name, 'category' => $service->category, 'archived' => true])->assertSessionHasNoErrors();

    expect($service->fresh()->archived_at)->not->toBeNull()
        ->and(Appointment::query()->withoutGlobalScopes()->find($visit->id)->service_id)->toBe($service->id);
    $this->actingAs($c->reception)->get('/wizyty/nowa')->assertInertia(fn ($page) => $page->where('offers', []));
    $this->actingAs($c->owner)->get('/uslugi')->assertInertia(fn ($page) => $page->where('offers', [])->has('archivedOffers', 1));

    $this->actingAs($c->owner)->put("/uslugi/katalog/{$service->id}", ['name' => 'Strzyżenie klasyczne', 'category' => $service->category, 'archived' => false])->assertSessionHasNoErrors();
    expect($service->fresh())->archived_at->toBeNull()->name->toBe('Strzyżenie klasyczne');
});
