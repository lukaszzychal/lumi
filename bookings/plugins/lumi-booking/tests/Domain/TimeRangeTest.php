<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Domain;

use Lumi\Booking\Domain\TimeRange;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TimeRangeTest extends TestCase
{
    private function r(string $a, string $b): TimeRange
    {
        return new TimeRange(new \DateTimeImmutable($a, new \DateTimeZone('UTC')), new \DateTimeImmutable($b, new \DateTimeZone('UTC')));
    }

    #[Test]
    public function ranges_that_only_touch_do_not_overlap(): void
    {
        self::assertFalse($this->r('2026-11-05 10:00', '2026-11-05 11:00')->overlaps($this->r('2026-11-05 11:00', '2026-11-05 12:00')));
    }

    #[Test]
    public function partially_shared_time_overlaps(): void
    {
        self::assertTrue($this->r('2026-11-05 10:00', '2026-11-05 11:00')->overlaps($this->r('2026-11-05 10:30', '2026-11-05 11:30')));
    }

    #[Test]
    public function end_must_be_after_start(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->r('2026-11-05 10:00', '2026-11-05 10:00');
    }

    #[Test]
    public function times_are_normalised_to_utc(): void
    {
        $warsaw = new \DateTimeZone('Europe/Warsaw');
        $range = new TimeRange(new \DateTimeImmutable('2026-11-05 10:00', $warsaw), new \DateTimeImmutable('2026-11-05 11:00', $warsaw));
        self::assertSame('09:00', $range->start->format('H:i'));
        self::assertSame(60, $range->minutes());
    }
}
