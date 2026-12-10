<?php

use App\Domain\Inventory\InsufficientStock;
use App\Domain\Inventory\MovementType;
use App\Features\Inventory\LowStockNotification;
use App\Features\Inventory\Stockroom;
use App\Models\Appointment;
use App\Models\ServiceConsumable;
use App\Models\StockLevel;
use App\Models\StockMovement;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\DemoChain;

beforeEach(function () {
    $this->chain = DemoChain::create();
    inTenant($this->chain->tenant);
    $this->stock = app(Stockroom::class);
});

function balance(int $salonId, int $productId): int
{
    return (int) StockLevel::query()->where('salon_id', $salonId)->where('product_id', $productId)->value('quantity');
}

it('keeps the balance equal to the sum of ledger lines', function () {
    $c = $this->chain;
    $this->stock->deliver($c->salon->id, $c->product, 1000, $c->owner);
    $this->stock->sell($c->salon->id, $c->product, 250, $c->owner);
    $this->stock->transfer($c->salon->id, $c->otherSalon->id, $c->product, 300, $c->owner);
    $this->stock->count($c->salon->id, $c->product, 420, $c->owner);

    expect(balance($c->salon->id, $c->product->id))->toBe(420)
        ->and((int) StockMovement::query()->where('salon_id', $c->salon->id)->sum('quantity_change'))->toBe(420)
        ->and(balance($c->otherSalon->id, $c->product->id))->toBe(300)
        ->and(StockMovement::query()->where('type', MovementType::Correction)->value('quantity_change'))->toBe(-30);
});

it('refuses to sell more than is on the shelf and writes nothing', function () {
    $c = $this->chain;
    $this->stock->deliver($c->salon->id, $c->product, 2, $c->owner);

    expect(fn () => $this->stock->sell($c->salon->id, $c->product, 3, $c->owner))->toThrow(InsufficientStock::class);
    expect(balance($c->salon->id, $c->product->id))->toBe(2)
        ->and(StockMovement::query()->count())->toBe(1);
});

it('writes both halves of a transfer with one id, or neither', function () {
    $c = $this->chain;
    $this->stock->deliver($c->salon->id, $c->product, 100, $c->owner);

    [$out, $in] = $this->stock->transfer($c->salon->id, $c->otherSalon->id, $c->product, 40, $c->owner);
    expect($out->transfer_id)->toBe($in->transfer_id)
        ->and($out->quantity_change)->toBe(-40)
        ->and($in->quantity_change)->toBe(40);

    expect(fn () => $this->stock->transfer($c->salon->id, $c->otherSalon->id, $c->product, 500, $c->owner))->toThrow(InsufficientStock::class);
    expect(StockMovement::query()->count())->toBe(3);
});

it('never lets anyone edit or delete a ledger line', function (string $operation) {
    $c = $this->chain;
    $line = $this->stock->deliver($c->salon->id, $c->product, 10, $c->owner);

    $operation === 'update'
        ? DB::table('stock_movements')->where('id', $line->id)->update(['quantity_change' => 999])
        : DB::table('stock_movements')->where('id', $line->id)->delete();
})->with(['update', 'delete'])->throws(QueryException::class, 'append-only');

it('uses a service\'s consumables when the visit is completed, once', function () {
    $c = $this->chain;
    $this->stock->deliver($c->salon->id, $c->product, 500, $c->owner);
    ServiceConsumable::create(['service_id' => $c->offer->service_id, 'product_id' => $c->product->id, 'quantity' => 60]);
    $visit = Appointment::factory()->visit($c->offer, $c->stylist, $c->client, now()->addHour()->startOfHour()->toImmutable())->create();

    $this->actingAs($c->stylist)->post("/wizyty/{$visit->id}/wynik", ['status' => 'completed']);
    $this->actingAs($c->stylist)->post("/wizyty/{$visit->id}/wynik", ['status' => 'completed']);

    expect(balance($c->salon->id, $c->product->id))->toBe(440)
        ->and(StockMovement::query()->where('type', MovementType::Usage)->where('appointment_id', $visit->id)->count())->toBe(1);
});

it('alerts the owner and the salon manager once when stock falls to the threshold', function () {
    Notification::fake();
    $c = $this->chain;
    $this->stock->deliver($c->salon->id, $c->product, 600, $c->owner);
    StockLevel::query()->where('salon_id', $c->salon->id)->update(['low_stock_threshold' => 500]);

    $this->stock->sell($c->salon->id, $c->product, 50, $c->owner);
    $this->stock->sell($c->salon->id, $c->product, 60, $c->owner);
    $this->stock->sell($c->salon->id, $c->product, 10, $c->owner);

    Notification::assertSentTo([$c->owner, $c->manager], LowStockNotification::class, 1);
    Notification::assertNotSentTo([$c->stylist, $c->reception], LowStockNotification::class);
});

it('records movements over HTTP with validation messages in Polish', function () {
    $c = $this->chain;

    $this->actingAs($c->manager)->post('/magazyn/ruchy', ['kind' => 'delivery', 'salon_id' => $c->salon->id, 'product_id' => $c->product->id, 'quantity' => 300])
        ->assertSessionHasNoErrors();
    $this->actingAs($c->manager)->post('/magazyn/ruchy', ['kind' => 'sale', 'salon_id' => $c->salon->id, 'product_id' => $c->product->id, 'quantity' => 301])
        ->assertSessionHasErrors(['quantity' => 'Za mało na stanie: dostępne 300, potrzebne 301.']);
    // A manager cannot book stock into another salon of the chain.
    $this->actingAs($c->manager)->post('/magazyn/ruchy', ['kind' => 'delivery', 'salon_id' => $c->otherSalon->id, 'product_id' => $c->product->id, 'quantity' => 5])
        ->assertForbidden();
});
