<?php

declare(strict_types=1);

namespace App\Domain\Inventory;

use InvalidArgumentException;

/**
 * Rules for one line of the append-only stock ledger. The caller holds a row lock on the stock level,
 * so "current" is the real balance when these rules run.
 */
final class StockLedger
{
    /**
     * Signed change for a movement. For a stock-take correction the quantity is what was counted,
     * so the change may be negative; every other movement must keep the balance at zero or above.
     */
    public static function change(MovementType $type, int $current, int $quantity): int
    {
        if ($quantity < 0 || ($quantity === 0 && $type !== MovementType::Correction)) {
            throw new InvalidArgumentException('Ilość musi być większa od zera.');
        }

        if ($type === MovementType::Correction) {
            return $quantity - $current;
        }

        $change = $type->direction() * $quantity;
        if ($current + $change < 0) {
            throw InsufficientStock::for($current, $quantity);
        }

        return $change;
    }

    /** True only on the movement that takes the balance to or below the threshold, so one alert per dip. */
    public static function crossedLowStock(int $before, int $after, int $threshold): bool
    {
        return $threshold > 0 && $before > $threshold && $after <= $threshold;
    }

    public static function isLow(int $quantity, int $threshold): bool
    {
        return $threshold > 0 && $quantity <= $threshold;
    }
}
