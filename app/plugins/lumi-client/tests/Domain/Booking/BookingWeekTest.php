<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Domain\Booking;

use Lumi\Client\Domain\Booking\BookingWeek;
use PHPUnit\Framework\TestCase;

final class BookingWeekTest extends TestCase
{
    public function test_the_first_week_starts_today(): void
    {
        $days = BookingWeek::days('2026-12-10', 0);

        self::assertSame(['2026-12-10', '2026-12-11', '2026-12-12', '2026-12-13', '2026-12-14', '2026-12-15', '2026-12-16'], $days);
    }

    public function test_later_weeks_follow_on_and_cross_the_month_and_year(): void
    {
        $days = BookingWeek::days('2026-12-24', 1);

        self::assertSame('2026-12-31', $days[0]);
        self::assertSame('2027-01-06', $days[6]);
    }

    public function test_days_are_calendar_days_across_the_dst_change(): void
    {
        $days = BookingWeek::days('2027-03-25', 0);

        self::assertSame(['2027-03-25', '2027-03-26', '2027-03-27', '2027-03-28', '2027-03-29', '2027-03-30', '2027-03-31'], $days);
    }

    public function test_only_weeks_inside_the_booking_horizon_are_allowed(): void
    {
        self::assertTrue(BookingWeek::allowed(0));
        self::assertTrue(BookingWeek::allowed(BookingWeek::MAX_WEEKS - 1));
        self::assertFalse(BookingWeek::allowed(-1));
        self::assertFalse(BookingWeek::allowed(BookingWeek::MAX_WEEKS));
    }

    public function test_a_week_outside_the_horizon_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BookingWeek::days('2026-12-10', BookingWeek::MAX_WEEKS);
    }
}
