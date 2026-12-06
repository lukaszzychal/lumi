<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Pricing;

/**
 * Price changes of one product (or variation), for the Omnibus rule: next to a reduced price the shop shows the
 * lowest price of the 30 days before the reduction started. Entries are [unix time, price in grosze], oldest first.
 *
 * A reduction is the run of price cuts at the end of the history (a deeper cut during a promotion belongs to the
 * same promotion); it starts at the first of those cuts. The reference is the lowest price in force during the
 * 30 days before that start, including the price already in force when the window opened.
 */
final class PriceHistory
{
    public const WINDOW_DAYS = 30;
    private const DAY = 86400;

    /** @param list<array{0:int,1:int}> $entries */
    public function __construct(private readonly array $entries = [])
    {
    }

    /** @param array<mixed> $stored */
    public static function fromArray(array $stored): self
    {
        $history = new self();
        foreach ($stored as $entry) {
            if (!is_array($entry) || !is_int($entry[0] ?? null) || !is_int($entry[1] ?? null)) {
                return new self();
            }
            $history = $history->with($entry[0], $entry[1]);
        }
        return $history;
    }

    /** A new price from a moment on; saving the same price again changes nothing. */
    public function with(int $time, int $price): self
    {
        $last = $this->entries[array_key_last($this->entries) ?? 0] ?? null;
        if ($last !== null && $time < $last[0]) {
            throw new \InvalidArgumentException('Price history cannot go back in time.');
        }
        if ($last !== null && $last[1] === $price) {
            return $this;
        }
        return new self([...$this->entries, [$time, $price]]);
    }

    /** @return list<array{0:int,1:int}> */
    public function entries(): array
    {
        return $this->entries;
    }

    /** Lowest price of the 30 days before the current reduction, or null when the current price is not a reduction. */
    public function lowestBeforeReduction(): ?int
    {
        $count = count($this->entries);
        $start = $count - 1;
        while ($start > 0 && $this->entries[$start][1] < $this->entries[$start - 1][1]) {
            $start--;
        }
        if ($start >= $count - 1) {
            return null; // no cut at the end: the current price is not a reduction
        }
        $cutAt = $this->entries[$start + 1][0]; // first cut of the current reduction
        $before = array_slice($this->entries, 0, $start + 1);
        $windowStart = $cutAt - self::WINDOW_DAYS * self::DAY;
        $prices = [];
        foreach ($before as $i => [$time, $price]) {
            $nextTime = $before[$i + 1][0] ?? $cutAt;
            if ($nextTime > $windowStart) { // in force at some moment of the window
                $prices[] = $price;
            }
        }
        return $prices === [] ? null : min($prices);
    }

    /** Keeps what a reduction starting within $days could still need: newer entries and the one in force at the cut-off. */
    public function trimmed(int $now, int $days): self
    {
        $cutoff = $now - $days * self::DAY;
        $kept = [];
        foreach ($this->entries as $i => $entry) {
            $next = $this->entries[$i + 1][0] ?? PHP_INT_MAX;
            if ($next > $cutoff) {
                $kept[] = $entry;
            }
        }
        return new self($kept);
    }
}
