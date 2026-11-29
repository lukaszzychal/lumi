<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

use Lumi\Booking\Domain\Clock;

final class SystemClock implements Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
