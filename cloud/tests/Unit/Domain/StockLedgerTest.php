<?php

use App\Domain\Inventory\InsufficientStock;
use App\Domain\Inventory\MovementType;
use App\Domain\Inventory\StockLedger;

it('adds a delivery and takes usage, sale and transfer out', function (MovementType $type, int $expected) {
    // Arrange
    $current = 500;

    // Act
    $change = StockLedger::change($type, $current, 200);

    // Assert
    expect($change)->toBe($expected);
})->with([
    'delivery' => [MovementType::Delivery, 200],
    'transfer in' => [MovementType::TransferIn, 200],
    'usage' => [MovementType::Usage, -200],
    'sale' => [MovementType::Sale, -200],
    'transfer out' => [MovementType::TransferOut, -200],
]);

it('refuses a movement that would take stock below zero', function (MovementType $type) {
    StockLedger::change($type, 100, 101);
})->with([MovementType::Usage, MovementType::Sale, MovementType::TransferOut])
    ->throws(InsufficientStock::class);

it('allows taking exactly what is on the shelf', function () {
    expect(StockLedger::change(MovementType::Sale, 3, 3))->toBe(-3);
});

it('turns a stock-take count into a signed correction', function () {
    expect(StockLedger::change(MovementType::Correction, 750, 700))->toBe(-50)
        ->and(StockLedger::change(MovementType::Correction, 700, 750))->toBe(50)
        ->and(StockLedger::change(MovementType::Correction, 40, 0))->toBe(-40);
});

it('rejects zero and negative quantities for regular movements', function (int $quantity) {
    StockLedger::change(MovementType::Delivery, 10, $quantity);
})->with([0, -5])->throws(InvalidArgumentException::class);

it('reports low stock once, on the movement that crosses the threshold', function () {
    expect(StockLedger::crossedLowStock(before: 600, after: 500, threshold: 500))->toBeTrue()
        ->and(StockLedger::crossedLowStock(before: 500, after: 400, threshold: 500))->toBeFalse()
        ->and(StockLedger::crossedLowStock(before: 900, after: 700, threshold: 500))->toBeFalse()
        ->and(StockLedger::crossedLowStock(before: 900, after: 100, threshold: 0))->toBeFalse();
});

it('treats a zero threshold as "no alerts"', function () {
    expect(StockLedger::isLow(0, 0))->toBeFalse()
        ->and(StockLedger::isLow(5, 5))->toBeTrue();
});
