<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Loyalty;

/**
 * One point per złoty of the service's catalogue price. Prices in A2 are text ("od 120 zł"),
 * so the first whole number in the text counts; text without a number earns nothing.
 */
final class PointsForPrice
{
    public static function fromPriceText(string $price): int
    {
        // Spaces (also non-breaking) group thousands in Polish prices: "1 200 zł".
        if (preg_match('/\d{1,3}(?:[ \x{00A0}]\d{3})+|\d+/u', $price, $m) !== 1) {
            return 0;
        }
        return (int) preg_replace('/\D/u', '', $m[0]);
    }
}
