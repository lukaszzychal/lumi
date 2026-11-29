<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Support;

use Lumi\Booking\Domain\Clock;

final class FixedClock implements Clock
{
    public function __construct(private \DateTimeImmutable $now)
    {
    }

    public static function at(string $local, string $zone = 'Europe/Warsaw'): self
    {
        return new self(new \DateTimeImmutable($local, new \DateTimeZone($zone)));
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
