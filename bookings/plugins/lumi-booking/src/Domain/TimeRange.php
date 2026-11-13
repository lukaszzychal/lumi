<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/** Przedział czasu [start, end) w UTC. Domena liczy wszystko w UTC; strefa lokalna tylko przy grafiku. */
final readonly class TimeRange
{
    public \DateTimeImmutable $start;
    public \DateTimeImmutable $end;

    public function __construct(\DateTimeImmutable $start, \DateTimeImmutable $end)
    {
        $utc = new \DateTimeZone('UTC');
        $this->start = $start->setTimezone($utc);
        $this->end = $end->setTimezone($utc);
        if ($this->end <= $this->start) {
            throw new \InvalidArgumentException('Koniec przedziału musi być po jego początku.');
        }
    }

    public function minutes(): int
    {
        return intdiv($this->end->getTimestamp() - $this->start->getTimestamp(), 60);
    }

    /** Czy przedziały mają wspólny kawałek (stykające się końcem do początku NIE zachodzą na siebie). */
    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    public function contains(self $other): bool
    {
        return $this->start <= $other->start && $other->end <= $this->end;
    }
}
