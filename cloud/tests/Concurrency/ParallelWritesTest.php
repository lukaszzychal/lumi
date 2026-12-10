<?php

use App\Domain\Access\Role;
use App\Models\Appointment;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use Tests\Support\DemoChain;

/*
 * Real parallelism: separate PHP processes, each with its own database connection, hitting the same row or slot
 * at the same moment. Data must be committed for the workers to see it, so this suite migrates instead of using
 * transactions, and cleans up after itself.
 */

beforeEach(function () {
    Artisan::call('migrate:fresh', ['--force' => true]);
    $this->chain = DemoChain::create();
});

afterEach(function () {
    Artisan::call('migrate:fresh', ['--force' => true]);
});

/** @return list<string> outputs of the workers */
function runWorkers(int $count, string $action, array $args): array
{
    $script = base_path('tests/Support/race-worker.php');
    $start = microtime(true) + 1.5; // every worker waits for the same instant, then writes
    $pool = Process::pool(function ($pool) use ($count, $script, $action, $args, $start) {
        for ($i = 0; $i < $count; $i++) {
            $pool->path(base_path())->env(['APP_ENV' => 'testing', 'DB_DATABASE' => config('database.connections.pgsql.database')])
                ->command([PHP_BINARY, $script, $action, (string) $start, ...array_map('strval', $args)]);
        }
    })->start()->wait();

    return array_map(fn ($r) => trim($r->output()).trim($r->errorOutput()), $pool->collect()->all());
}

it('lets exactly one of eight parallel bookings of the same slot win', function () {
    $c = $this->chain;
    $start = now()->addDays(2)->setTime(11, 0)->format('Y-m-d H:i');

    $results = runWorkers(8, 'book', [$c->tenant->id, $c->offer->id, $c->stylist->id, $c->client->id, $c->reception->id, $start]);

    expect(array_count_values($results))->toEqual(['booked' => 1, 'taken' => 7]);
    $count = app(TenantContext::class)->runAsSystem(fn () => Appointment::query()->count());
    expect($count)->toBe(1);
});

it('sells the last ten bottles exactly once across eight parallel sales of three', function () {
    $c = $this->chain;
    app(TenantContext::class)->runAs($c->tenant, fn () => app(\App\Features\Inventory\Stockroom::class)->deliver($c->salon->id, $c->product, 10, $c->owner));

    $results = runWorkers(8, 'sell', [$c->tenant->id, $c->salon->id, $c->product->id, $c->owner->id, 3]);

    expect(array_count_values($results))->toEqual(['sold' => 3, 'short' => 5]);
    [$balance, $sum] = app(TenantContext::class)->runAsSystem(fn () => [
        StockLevel::query()->where('salon_id', $c->salon->id)->value('quantity'),
        (int) StockMovement::query()->where('salon_id', $c->salon->id)->sum('quantity_change'),
    ]);
    expect($balance)->toBe(1)->and($sum)->toBe(1);
});
