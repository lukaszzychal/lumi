<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\GiftCard;

/**
 * A gift card's history (append-only) and the rules that decide the next line (ADR 0003).
 * available = issued − settled − active holds. A hold is active until it is released or its visit is settled.
 * The ledger only decides; storing a line atomically (one card locked at a time) is the adapter's job.
 */
final class Ledger
{
    /** @param list<Operation> $operations */
    public function __construct(private readonly array $operations)
    {
        if (($operations[0] ?? null)?->type !== OperationType::Issue) {
            throw new \InvalidArgumentException('A gift card ledger starts with its issue.');
        }
    }

    public function with(Operation ...$operations): self
    {
        return new self([...$this->operations, ...$operations]);
    }

    /** @return list<Operation> */
    public function operations(): array
    {
        return $this->operations;
    }

    public function available(): int
    {
        $total = 0;
        foreach ($this->operations as $op) {
            $total += match ($op->type) {
                OperationType::Issue => $op->amount,
                OperationType::Settle => -$op->amount,
                default => 0,
            };
        }
        foreach ($this->activeHolds() as $amount) {
            $total -= $amount;
        }
        return max(0, $total);
    }

    public function heldFor(string $visit): int
    {
        return $this->activeHolds()[$visit] ?? 0;
    }

    /** Reserves up to the requested amount for a visit (the service price is only "from …" until the visit). */
    public function hold(string $visit, int $requested): Operation
    {
        if ($requested <= 0) {
            throw new GiftCardRejected(RejectionReason::InvalidAmount);
        }
        if ($this->isSettled($visit)) {
            throw new GiftCardRejected(RejectionReason::AlreadySettled);
        }
        if (isset($this->activeHolds()[$visit])) {
            throw new GiftCardRejected(RejectionReason::AlreadyUsedForVisit);
        }
        $available = $this->available();
        if ($available === 0) {
            throw new GiftCardRejected(RejectionReason::NoBalance);
        }
        return Operation::hold($visit, min($requested, $available));
    }

    /** Gives a visit's hold back (cancelled visit). Nothing to do when there is no active hold. */
    public function release(string $visit): ?Operation
    {
        $held = $this->activeHolds()[$visit] ?? null;
        return $held === null ? null : Operation::release($visit, $held);
    }

    /** Charges the final price: the visit's own hold plus free balance; the client pays the rest on the spot. */
    public function settle(string $visit, int $price): Settlement
    {
        if ($price <= 0) {
            throw new GiftCardRejected(RejectionReason::InvalidAmount);
        }
        if ($this->isSettled($visit)) {
            throw new GiftCardRejected(RejectionReason::AlreadySettled);
        }
        $usable = $this->available() + $this->heldFor($visit);
        if ($usable === 0) {
            throw new GiftCardRejected(RejectionReason::NoBalance);
        }
        $fromCard = min($price, $usable);
        return new Settlement($fromCard, $price - $fromCard, Operation::settle($visit, $fromCard));
    }

    private function isSettled(string $visit): bool
    {
        foreach ($this->operations as $op) {
            if ($op->type === OperationType::Settle && $op->visit === $visit) {
                return true;
            }
        }
        return false;
    }

    /** @return array<string,int> visit => held amount */
    private function activeHolds(): array
    {
        $holds = [];
        foreach ($this->operations as $op) {
            if ($op->visit === null) {
                continue;
            }
            match ($op->type) {
                OperationType::Hold => $holds[$op->visit] = $op->amount,
                OperationType::Release, OperationType::Settle => $holds = array_diff_key($holds, [$op->visit => true]),
                default => null,
            };
        }
        return $holds;
    }
}
