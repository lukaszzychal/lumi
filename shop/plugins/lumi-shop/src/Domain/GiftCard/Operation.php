<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\GiftCard;

/** One line of a gift card's ledger. Amount in grosze; `visit` is the booking reference (null for issue). */
final class Operation
{
    private function __construct(
        public readonly OperationType $type,
        public readonly int $amount,
        public readonly ?string $visit,
    ) {
        if ($amount < 0) {
            throw new \InvalidArgumentException('Operation amount cannot be negative.');
        }
    }

    public static function issue(int $amount): self
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('A card must be issued with a positive value.');
        }
        return new self(OperationType::Issue, $amount, null);
    }

    public static function hold(string $visit, int $amount): self
    {
        return new self(OperationType::Hold, $amount, $visit);
    }

    public static function release(string $visit, int $amount): self
    {
        return new self(OperationType::Release, $amount, $visit);
    }

    public static function settle(string $visit, int $amount): self
    {
        return new self(OperationType::Settle, $amount, $visit);
    }

    /** Rebuilds a stored line. */
    public static function from(string $type, int $amount, ?string $visit): self
    {
        return new self(OperationType::from($type), $amount, $visit);
    }
}
