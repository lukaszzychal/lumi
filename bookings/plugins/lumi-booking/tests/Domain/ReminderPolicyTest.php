<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Domain;

use Lumi\Booking\Domain\ReminderPolicy;
use Lumi\Booking\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ReminderPolicyTest extends TestCase
{
    /** @return iterable<string,array{string,string,bool}> */
    public static function moments(): iterable
    {
        // visit: 2026-11-05 10:00 (Warsaw)
        yield 'more than a day before' => ['2026-11-04 09:59', '2026-11-01 12:00', false];
        yield 'exactly 24 hours before' => ['2026-11-04 10:00', '2026-11-01 12:00', true];
        yield 'in the middle of the window' => ['2026-11-04 16:00', '2026-11-01 12:00', true];
        yield 'one minute before the cancellation deadline' => ['2026-11-04 21:59', '2026-11-01 12:00', true];
        yield 'cancellation no longer possible' => ['2026-11-04 22:00', '2026-11-01 12:00', false];
        yield 'after the visit' => ['2026-11-05 11:00', '2026-11-01 12:00', false];
        yield 'booked exactly 24 hours before' => ['2026-11-04 10:00', '2026-11-04 10:00', true];
        yield 'booked less than a day before: confirmation is enough' => ['2026-11-04 16:00', '2026-11-04 15:00', false];
    }

    #[Test]
    #[DataProvider('moments')]
    public function reminds_only_while_the_client_can_still_cancel(string $now, string $bookedAt, bool $expected): void
    {
        $due = (new ReminderPolicy())->isDue(Fixtures::utc('2026-11-05 10:00'), Fixtures::utc($bookedAt), Fixtures::utc($now));
        self::assertSame($expected, $due);
    }

    #[Test]
    public function counts_real_hours_across_the_daylight_saving_change(): void
    {
        // The clock goes back on 2026-10-25, so 24 real hours before 10:00 is 11:00 the day before.
        $visit = Fixtures::utc('2026-10-25 10:00');
        $booked = Fixtures::utc('2026-10-20 10:00');
        self::assertFalse((new ReminderPolicy())->isDue($visit, $booked, Fixtures::utc('2026-10-24 10:59')));
        self::assertTrue((new ReminderPolicy())->isDue($visit, $booked, Fixtures::utc('2026-10-24 11:00')));
    }

    #[Test]
    public function visit_window_contains_exactly_the_visits_that_may_be_due(): void
    {
        $w = (new ReminderPolicy())->visitWindow(Fixtures::utc('2026-11-04 10:00'));
        self::assertEquals(Fixtures::utc('2026-11-04 22:00'), $w->start);
        self::assertEquals(Fixtures::utc('2026-11-05 10:00'), $w->end);
    }
}
