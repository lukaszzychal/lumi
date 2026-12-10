<?php

// One contender in a race test (tests/Concurrency). Boots the app, waits for the shared start time, writes once.
// Prints one word: booked|taken for bookings, sold|short for sales.

use App\Domain\Inventory\InsufficientStock;
use App\Features\Calendar\AppointmentBook;
use App\Features\Calendar\SlotTaken;
use App\Features\Inventory\Stockroom;
use App\Models\Client;
use App\Models\Product;
use App\Models\SalonService;
use App\Models\User;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$script, $action, $startAt] = array_slice($argv, 0, 3);
$args = array_slice($argv, 3);
$tenantId = (int) $args[0];
app(TenantContext::class)->set($tenantId);
DB::connection()->getPdo(); // connect before the start line, so only the write races

$wait = (float) $startAt - microtime(true);
if ($wait > 0) {
    usleep((int) ($wait * 1_000_000));
}

if ($action === 'book') {
    [, $offerId, $stylistId, $clientId, $actorId, $start] = $args;
    try {
        app(AppointmentBook::class)->book(
            SalonService::query()->with('salon')->findOrFail($offerId),
            User::query()->findOrFail($stylistId),
            Client::query()->findOrFail($clientId),
            CarbonImmutable::createFromFormat('Y-m-d H:i', $start),
            null,
            User::query()->findOrFail($actorId),
        );
        echo 'booked';
    } catch (SlotTaken) {
        echo 'taken';
    }
}

if ($action === 'sell') {
    [, $salonId, $productId, $actorId, $quantity] = $args;
    try {
        app(Stockroom::class)->sell((int) $salonId, Product::query()->findOrFail($productId), (int) $quantity, User::query()->findOrFail($actorId));
        echo 'sold';
    } catch (InsufficientStock) {
        echo 'short';
    }
}
