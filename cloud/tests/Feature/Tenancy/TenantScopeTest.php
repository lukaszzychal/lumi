<?php

use App\Features\Inventory\Stockroom;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use App\Models\ReportExport;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\Service;
use App\Models\ServiceConsumable;
use App\Models\SmsMessage;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\User;
use App\Tenancy\CrossTenantWrite;
use App\Tenancy\MissingTenant;
use App\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Tests\Support\DemoChain;

/** Builds one row of every tenant-owned model for a chain, so the isolation checks cover them all. */
function fillChain(DemoChain $c): void
{
    app(TenantContext::class)->runAs($c->tenant, function () use ($c): void {
        $start = now()->addDay()->setTime(10, 0)->toImmutable();
        $visit = Appointment::factory()->visit($c->offer, $c->stylist, $c->client, $start)->create();
        app(Stockroom::class)->deliver($c->salon->id, $c->product, 500, $c->owner);
        SmsMessage::create(['salon_id' => $c->salon->id, 'appointment_id' => $visit->id, 'kind' => 'reminder', 'to' => '+48601234567', 'body' => 'x', 'parts' => 1, 'gateway' => 'sandbox', 'status' => 'sent']);
        ReportExport::create(['user_id' => $c->owner->id, 'kind' => 'visits', 'period_from' => '2026-12-01', 'period_to' => '2026-12-07']);
        ServiceConsumable::create(['service_id' => $c->offer->service_id, 'product_id' => $c->product->id, 'quantity' => 10]);
    });
}

dataset('tenant models', [
    Salon::class, Service::class, SalonService::class, Client::class, Appointment::class, Product::class,
    StockLevel::class, StockMovement::class, SmsMessage::class, ReportExport::class, ServiceConsumable::class, User::class,
]);

it('shows each chain only its own rows of every model', function (string $model) {
    // Arrange
    $a = DemoChain::create();
    $b = DemoChain::create();
    fillChain($a);
    fillChain($b);

    // Act
    inTenant($a->tenant);
    $tenantIds = $model::query()->pluck('tenant_id')->unique()->values()->all();
    $foreignId = app(TenantContext::class)->runAs($b->tenant, fn () => $model::query()->value('id'));

    // Assert
    expect($tenantIds)->toBe([$a->tenant->id])
        ->and($foreignId)->not->toBeNull()
        ->and($model::query()->find($foreignId))->toBeNull();
})->with('tenant models');

it('returns nothing when no tenant is set (fail closed)', function (string $model) {
    $a = DemoChain::create();
    fillChain($a);

    expect($model::query()->count())->toBe(0);
})->with([
    Salon::class, Service::class, SalonService::class, Client::class, Appointment::class, Product::class,
    StockLevel::class, StockMovement::class, SmsMessage::class, ReportExport::class,
]);

it('stamps new rows with the current tenant', function () {
    $a = DemoChain::create();
    inTenant($a->tenant);

    $service = Service::create(['name' => 'Nowa usługa', 'category' => 'Włosy']);

    expect($service->tenant_id)->toBe($a->tenant->id);
});

it('refuses to write a row of another chain from inside a tenant context', function () {
    $a = DemoChain::create();
    $b = DemoChain::create();
    inTenant($a->tenant);

    $service = new Service(['name' => 'Podrzucona', 'category' => 'Włosy']);
    $service->tenant_id = $b->tenant->id;
    $service->save();
})->throws(CrossTenantWrite::class);

it('refuses to save a tenant-owned row with no tenant at all', function () {
    Service::create(['name' => 'Bez sieci', 'category' => 'Włosy']);
})->throws(MissingTenant::class);

it('lets the database refuse a visit that mixes two chains (composite foreign key)', function () {
    $a = DemoChain::create();
    $b = DemoChain::create();

    // Bypass Eloquent completely: the last line of defence is the schema.
    DB::table('appointments')->insert([
        'tenant_id' => $a->tenant->id,
        'salon_id' => $a->salon->id,
        'stylist_id' => $b->stylist->id,
        'client_id' => $a->client->id,
        'service_id' => $a->offer->service_id,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHour(),
        'price_grosz' => 100,
        'status' => 'booked',
    ]);
})->throws(QueryException::class, 'appointments_tenant_id_stylist_id_foreign');
