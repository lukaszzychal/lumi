<?php

use App\Domain\Access\Role;
use App\Domain\Inventory\MovementType;
use App\Domain\Scheduling\AppointmentStatus;
use App\Features\Inventory\Stockroom;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use App\Models\ReportExport;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SmsMessage;
use App\Models\User;
use App\Tenancy\TenantContext;
use Tests\Support\DemoChain;

beforeEach(function () {
    $this->chain = DemoChain::create();
    $this->in = fn (Closure $fn) => app(TenantContext::class)->runAs($this->chain->tenant, $fn);
});

function productPayload(array $override = []): array
{
    return array_replace(['name' => 'Maska 250 ml', 'brand' => 'Lumi Pro', 'sku' => 'mk-250', 'category' => 'Pielęgnacja', 'unit' => 'ml', 'unit_cost_zl' => 0.25, 'retail_price_zl' => null], $override);
}

function bookedVisit(DemoChain $c, int $daysAhead = 3, array $attributes = []): Appointment
{
    return app(TenantContext::class)->runAs($c->tenant, fn () => Appointment::factory()
        ->visit($c->offer, $c->stylist, $c->client, now()->addDays($daysAhead)->setTime(10, 0)->toImmutable())->create($attributes));
}

it('lets the owner add, edit and delete an unused product, and archive one with history', function () {
    $c = $this->chain;
    $this->actingAs($c->owner)->post('/magazyn/produkty', productPayload(['thresholds' => [$c->salon->id => 300]]))->assertSessionHasNoErrors();
    $product = ($this->in)(fn () => Product::query()->where('sku', 'MK-250')->sole());
    expect($product->unit_cost_grosz)->toBe(25)
        ->and(($this->in)(fn () => $product->stockLevels()->where('salon_id', $c->salon->id)->value('low_stock_threshold')))->toBe(300);

    $this->actingAs($c->owner)->put("/magazyn/produkty/{$product->id}", productPayload(['name' => 'Maska 500 ml', 'retail_price_zl' => 59]))->assertSessionHasNoErrors();
    expect($product->fresh())->name->toBe('Maska 500 ml')->retail_price_grosz->toBe(5900);

    $this->actingAs($c->owner)->delete("/magazyn/produkty/{$product->id}")->assertSessionHasNoErrors();
    expect(Product::query()->withoutGlobalScopes()->find($product->id))->toBeNull();

    ($this->in)(fn () => app(Stockroom::class)->deliver($c->salon->id, $c->product, 10, $c->owner, null));
    $this->actingAs($c->owner)->delete("/magazyn/produkty/{$c->product->id}");
    expect($c->product->fresh()->isArchived())->toBeTrue();
    $this->actingAs($c->manager)->post('/magazyn/ruchy', ['kind' => MovementType::Delivery->value, 'salon_id' => $c->salon->id, 'product_id' => $c->product->id, 'quantity' => 1])
        ->assertSessionHasErrors('product_id');
    $this->actingAs($c->owner)->post("/magazyn/produkty/{$c->product->id}/przywroc");
    expect($c->product->fresh()->isArchived())->toBeFalse();
});

it('lets a manager set thresholds of her salon only, and nothing else on products', function () {
    $c = $this->chain;
    $this->actingAs($c->manager)->post('/magazyn/produkty', productPayload())->assertForbidden();
    $this->actingAs($c->manager)->put("/magazyn/produkty/{$c->product->id}", productPayload())->assertForbidden();
    $this->actingAs($c->manager)->delete("/magazyn/produkty/{$c->product->id}")->assertForbidden();
    $this->actingAs($c->reception)->put("/magazyn/produkty/{$c->product->id}/progi", ['thresholds' => [$c->salon->id => 5]])->assertForbidden();

    $this->actingAs($c->manager)->put("/magazyn/produkty/{$c->product->id}/progi", ['thresholds' => [$c->salon->id => 40, $c->otherSalon->id => 99]])->assertSessionHasNoErrors();

    $levels = ($this->in)(fn () => $c->product->stockLevels()->pluck('low_stock_threshold', 'salon_id')->all());
    expect($levels)->toBe([$c->salon->id => 40]);
});

it('refuses to change the unit of a product that already has movements', function () {
    $c = $this->chain;
    ($this->in)(fn () => app(Stockroom::class)->deliver($c->salon->id, $c->product, 10, $c->owner, null));

    $this->actingAs($c->owner)->put("/magazyn/produkty/{$c->product->id}", productPayload(['sku' => $c->product->sku, 'unit' => 'szt']))
        ->assertSessionHasErrors('unit');
});

it('renames a category everywhere and deletes only an empty one', function () {
    $c = $this->chain;
    $category = ($this->in)(fn () => ServiceCategory::query()->where('name', $c->offer->service->category)->sole());

    $this->actingAs($c->owner)->put("/uslugi/kategorie/{$category->id}", ['name' => 'Fryzjerstwo'])->assertSessionHasNoErrors();
    expect($c->offer->service->fresh()->category)->toBe('Fryzjerstwo');
    $this->actingAs($c->owner)->delete("/uslugi/kategorie/{$category->id}")->assertSessionHasErrors('category');

    $this->actingAs($c->owner)->post('/uslugi/kategorie', ['name' => 'Brwi'])->assertSessionHasNoErrors();
    $empty = ($this->in)(fn () => ServiceCategory::query()->where('name', 'Brwi')->sole());
    $this->actingAs($c->manager)->delete("/uslugi/kategorie/{$empty->id}")->assertForbidden();
    $this->actingAs($c->owner)->delete("/uslugi/kategorie/{$empty->id}")->assertSessionHasNoErrors();
    expect(ServiceCategory::query()->withoutGlobalScopes()->find($empty->id))->toBeNull();
});

it('deletes a never-booked service, archives a booked one and removes an offer from one salon', function () {
    $c = $this->chain;
    $unused = ($this->in)(fn () => Service::create(['name' => 'Grzywka', 'category' => 'Nowa']));
    $this->actingAs($c->owner)->delete("/uslugi/katalog/{$unused->id}")->assertSessionHasNoErrors();
    expect(Service::query()->withoutGlobalScopes()->find($unused->id))->toBeNull()
        ->and(ServiceCategory::query()->withoutGlobalScopes()->where('name', 'Nowa')->exists())->toBeTrue();

    bookedVisit($c);
    $this->actingAs($c->owner)->delete("/uslugi/katalog/{$c->offer->service_id}");
    expect($c->offer->service->fresh()->isArchived())->toBeTrue();

    $this->actingAs($c->reception)->delete("/uslugi/{$c->offer->id}")->assertForbidden();
    $this->actingAs($c->manager)->delete("/uslugi/{$c->offer->id}")->assertSessionHasNoErrors();
    expect(SalonService::query()->withoutGlobalScopes()->find($c->offer->id))->toBeNull();
});

it('deletes a person without visits, deactivates one with visits and protects demo accounts', function () {
    $c = $this->chain;
    $fresh = User::factory()->inSalon($c->salon, Role::Reception)->create();
    $this->actingAs($c->manager)->delete("/zespol/{$fresh->id}")->assertSessionHasNoErrors();
    expect(User::query()->find($fresh->id))->toBeNull();

    bookedVisit($c);
    $this->actingAs($c->manager)->delete("/zespol/{$c->stylist->id}");
    expect($c->stylist->fresh())->not->toBeNull()->is_active->toBeFalse();

    $c->reception->forceFill(['is_demo' => true])->save();
    $this->actingAs($c->owner)->delete("/zespol/{$c->reception->id}")->assertSessionHas('error', 'Konto demo: nie można usunąć.');
    expect($c->reception->fresh())->not->toBeNull();
    $this->actingAs($c->owner)->delete("/zespol/{$c->owner->id}")->assertSessionHas('error');
    $this->actingAs($c->manager)->delete("/zespol/{$c->owner->id}")->assertForbidden();
});

it('deletes an empty salon, closes one with history and keeps demo salons', function () {
    $c = $this->chain;
    $empty = app(TenantContext::class)->runAsSystem(fn () => Salon::factory()->create(['tenant_id' => $c->tenant->id]));
    $this->actingAs($c->manager)->delete("/salony/{$empty->id}")->assertForbidden();
    $this->actingAs($c->owner)->delete("/salony/{$empty->id}")->assertSessionHasNoErrors();
    expect(Salon::query()->withoutGlobalScopes()->find($empty->id))->toBeNull();

    // otherSalon has a stylist: she must be moved or switched off first.
    $this->actingAs($c->owner)->delete("/salony/{$c->otherSalon->id}")->assertSessionHas('error');
    $c->otherStylist->forceFill(['is_active' => false])->save();
    $this->actingAs($c->owner)->delete("/salony/{$c->otherSalon->id}")->assertSessionHasNoErrors();
    expect($c->otherSalon->fresh()->isClosed())->toBeTrue();
    $this->actingAs($c->owner)->get('/kalendarz?salon='.$c->otherSalon->id)->assertNotFound();
    $this->actingAs($c->owner)->post("/salony/{$c->otherSalon->id}/otworz");
    expect($c->otherSalon->fresh()->isClosed())->toBeFalse();

    $c->salon->forceFill(['is_demo' => true])->save();
    $this->actingAs($c->owner)->delete("/salony/{$c->salon->id}")->assertSessionHas('error', 'Salon demo: nie można go usunąć ani zamknąć.');
});

it('deletes a client without visits and anonymises one with visits, SMS included', function () {
    $c = $this->chain;
    $lonely = ($this->in)(fn () => Client::factory()->of($c->salon)->create());
    $this->actingAs($c->reception)->delete("/klienci/{$lonely->id}")->assertRedirect('/klienci');
    expect(Client::query()->withoutGlobalScopes()->find($lonely->id))->toBeNull();

    $visit = bookedVisit($c);
    ($this->in)(fn () => SmsMessage::query()->create(['salon_id' => $c->salon->id, 'appointment_id' => $visit->id, 'kind' => 'reminder', 'to' => '+48601234567', 'body' => 'Anna, jutro 10:00', 'parts' => 1, 'gateway' => 'sandbox', 'status' => 'sent']));
    $this->actingAs($c->stylist)->delete("/klienci/{$c->client->id}")->assertForbidden();
    $this->actingAs($c->reception)->delete("/klienci/{$c->client->id}")->assertSessionHasNoErrors();

    $client = $c->client->fresh();
    $sms = ($this->in)(fn () => SmsMessage::query()->sole());
    expect($client->isAnonymised())->toBeTrue()->and($client->phone)->toBeNull()->and($client->email)->toBeNull()
        ->and($sms->to)->toBe('+48*********')->and($sms->body)->not->toContain('Anna')
        ->and($visit->fresh())->not->toBeNull();
    $this->actingAs($c->reception)->put("/klienci/{$client->id}", ['salon_id' => $c->salon->id, 'first_name' => 'X', 'last_name' => 'Y'])->assertForbidden();
});

it('edits a visit: service, stylist, time and note, with the price of the new service', function () {
    $c = $this->chain;
    $visit = bookedVisit($c);
    $other = ($this->in)(fn () => SalonService::factory()->offering($c->salon)->create(['price_grosz' => 30000, 'duration_minutes' => 90]));

    $this->actingAs($c->reception)->put("/wizyty/{$visit->id}", [
        'salon_service_id' => $other->id, 'stylist_id' => $c->stylist->id,
        'date' => now()->addDays(4)->format('Y-m-d'), 'time' => '11:00', 'notes' => 'Alergia na amoniak',
    ])->assertSessionHasNoErrors();

    $visit = $visit->fresh();
    expect($visit->service_id)->toBe($other->service_id)->and($visit->price_grosz)->toBe(30000)
        ->and($visit->notes)->toBe('Alergia na amoniak')
        ->and($visit->timeRange()->minutes())->toBe(90);
    $this->actingAs($c->reception)->put("/wizyty/{$visit->id}", ['salon_service_id' => SalonService::query()->withoutGlobalScopes()->where('salon_id', $c->otherSalon->id)->value('id'), 'stylist_id' => $c->stylist->id, 'date' => now()->addDays(4)->format('Y-m-d'), 'time' => '11:00'])
        ->assertSessionHasErrors('time');
    $this->actingAs($c->stylist)->put("/wizyty/{$visit->id}", ['stylist_id' => $c->stylist->id, 'date' => now()->addDays(5)->format('Y-m-d'), 'time' => '11:00'])->assertForbidden();
});

it('deletes only a cancelled visit, by the owner or manager', function () {
    $c = $this->chain;
    $visit = bookedVisit($c);
    $this->actingAs($c->manager)->delete("/wizyty/{$visit->id}")->assertSessionHas('error');

    $visit->forceFill(['status' => AppointmentStatus::Cancelled])->save();
    $this->actingAs($c->reception)->delete("/wizyty/{$visit->id}")->assertForbidden();
    $this->actingAs($c->manager)->delete("/wizyty/{$visit->id}")->assertRedirect();
    expect(Appointment::query()->withoutGlobalScopes()->find($visit->id))->toBeNull();
});

it('lets only the person who ordered an export delete it, file included', function () {
    Storage::fake('local');
    $c = $this->chain;
    $export = ($this->in)(fn () => ReportExport::create(['user_id' => $c->manager->id, 'kind' => 'visits', 'period_from' => '2026-12-01', 'period_to' => '2026-12-07', 'status' => 'ready', 'path' => 'exports/x.csv']));
    Storage::disk('local')->put('exports/x.csv', 'a;b');

    $this->actingAs($c->owner)->delete("/raporty/eksporty/{$export->id}")->assertForbidden();
    $this->actingAs($c->manager)->delete("/raporty/eksporty/{$export->id}")->assertSessionHasNoErrors();

    expect(ReportExport::query()->withoutGlobalScopes()->find($export->id))->toBeNull();
    Storage::disk('local')->assertMissing('exports/x.csv');
});
