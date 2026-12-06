<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Domain;

use Lumi\Booking\Domain\FollowUpPolicy;
use Lumi\Booking\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FollowUpPolicyTest extends TestCase
{
    /** @return iterable<string,array{string,bool}> */
    public static function moments(): iterable
    {
        // visit ends: 2026-12-05 11:00 (Warsaw; Fixtures::utc converts local times)
        yield 'during the visit' => ['2026-12-05 10:30', false];
        yield 'right after the visit' => ['2026-12-05 11:30', false];
        yield 'one minute too early' => ['2026-12-05 12:59', false];
        yield 'exactly two hours after' => ['2026-12-05 13:00', true];
        yield 'the next morning' => ['2026-12-06 08:00', true];
        yield 'one minute before the window closes' => ['2026-12-07 10:59', true];
        yield 'two days later: too late to be useful' => ['2026-12-07 11:00', false];
    }

    #[Test]
    #[DataProvider('moments')]
    public function thanks_once_a_little_after_the_visit_and_not_days_later(string $now, bool $expected): void
    {
        self::assertSame($expected, (new FollowUpPolicy())->isDue(Fixtures::utc('2026-12-05 11:00'), Fixtures::utc($now)));
    }

    #[Test]
    public function counts_real_hours_across_the_daylight_saving_change(): void
    {
        // Clocks go back on 2026-10-25 at 03:00 (01:00 UTC). A visit ending at 02:30 summer time (00:30 UTC) is due
        // two real hours later, when the wall clock shows only 03:30. Explicit UTC avoids the ambiguous local hour.
        $utc = new \DateTimeZone('UTC');
        $end = new \DateTimeImmutable('2026-10-25 00:30', $utc);
        self::assertFalse((new FollowUpPolicy())->isDue($end, new \DateTimeImmutable('2026-10-25 02:29', $utc)));
        self::assertTrue((new FollowUpPolicy())->isDue($end, new \DateTimeImmutable('2026-10-25 02:30', $utc)));
        self::assertSame('03:30', (new \DateTimeImmutable('2026-10-25 02:30', $utc))->setTimezone(new \DateTimeZone('Europe/Warsaw'))->format('H:i'));
    }

    #[Test]
    public function visit_window_contains_exactly_the_visits_that_may_be_due(): void
    {
        $w = (new FollowUpPolicy())->visitWindow(Fixtures::utc('2026-12-07 10:00'));
        self::assertEquals(Fixtures::utc('2026-12-05 10:00'), $w->start, 'ended at most 48 hours ago');
        self::assertEquals(Fixtures::utc('2026-12-07 08:00'), $w->end, 'ended at least 2 hours ago');
    }
}
