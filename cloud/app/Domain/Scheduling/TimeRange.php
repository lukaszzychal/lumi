<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use DateTimeImmutable;
use InvalidArgumentException;

/** Half-open range [start, end), the same semantics as the tstzrange in the database constraint. */
final readonly class TimeRange
{
    public function __construct(
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
    ) {
        if ($end <= $start) {
            throw new InvalidArgumentException('A time range must end after it starts.');
        }
    }

    public static function startingAt(DateTimeImmutable $start, int $minutes): self
    {
        return new self($start, $start->modify("+{$minutes} minutes"));
    }

    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    public function minutes(): int
    {
        return intdiv($this->end->getTimestamp() - $this->start->getTimestamp(), 60);
    }
}
