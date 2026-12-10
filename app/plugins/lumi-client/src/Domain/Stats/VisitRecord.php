<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Stats;

/** A visit reduced to what the owner statistics need. The customer key is a hash, never the address itself. */
final readonly class VisitRecord
{
    public function __construct(
        public \DateTimeImmutable $start,
        public \DateTimeImmutable $end,
        public bool $cancelled,
        public string $service,
        public int $price,
        public string $customerKey,
    ) {
    }
}
