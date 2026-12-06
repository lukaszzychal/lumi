<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Recommendation;

/** One product line of the cart: SKU, quantity and unit price in grosze. */
final class CartLine
{
    public function __construct(
        public readonly string $sku,
        public readonly int $quantity,
        public readonly int $unitPrice,
    ) {
    }
}
