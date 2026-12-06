<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Recommendation;

/** A set found in the cart: how many times and the discount for all of them, in grosze. */
final class AppliedSet
{
    public function __construct(
        public readonly ProductSet $set,
        public readonly int $count,
        public readonly int $amount,
    ) {
    }
}
