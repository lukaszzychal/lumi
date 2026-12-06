<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Pricing;

/** Unit price of a liquid product, per 100 ml in grosze, rounded half up (the price information act requires it next to the price). */
final class UnitPrice
{
    public static function per100Ml(int $price, int $ml): ?int
    {
        if ($ml <= 0 || $price < 0) {
            return null;
        }
        return intdiv($price * 100 * 2 + $ml, $ml * 2); // round half up without floats
    }
}
