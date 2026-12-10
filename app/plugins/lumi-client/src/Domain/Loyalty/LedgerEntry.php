<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Loyalty;

/** One line of the append-only points ledger. Points are always positive; the type says which way they go. */
final readonly class LedgerEntry
{
    public function __construct(
        public EntryType $type,
        public int $points,
        public \DateTimeImmutable $at,
        public ?int $bookingId = null,
        public string $label = '',
    ) {
        if ($points < 1) {
            throw new \InvalidArgumentException('A ledger entry needs a positive number of points.');
        }
    }
}
