<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\GiftCard;

/** Result of settling a visit: what the card covers, what the client pays on the spot, and the line to store. */
final class Settlement
{
    public function __construct(
        public readonly int $fromCard,
        public readonly int $toPay,
        public readonly Operation $operation,
    ) {
    }
}
