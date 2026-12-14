<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Booking;

/**
 * The week strip of the booking screen: seven calendar days from today, as in the A2 wizard. Past days never show,
 * because week 0 starts today; the horizon matches A2 (MAX_WEEKS in blocks/booking/view.js).
 */
final class BookingWeek
{
    public const MAX_WEEKS = 8;

    public static function allowed(int $week): bool
    {
        return $week >= 0 && $week < self::MAX_WEEKS;
    }

    /**
     * @param string $today the salon's local date, Y-m-d
     * @return list<string> seven local dates
     */
    public static function days(string $today, int $week): array
    {
        if (!self::allowed($week)) {
            throw new \InvalidArgumentException('Week outside the booking horizon.');
        }
        // Noon UTC keeps date arithmetic away from any midnight or DST edge.
        $first = new \DateTimeImmutable($today . ' 12:00', new \DateTimeZone('UTC'));
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[] = $first->modify('+' . ($week * 7 + $i) . ' days')->format('Y-m-d');
        }
        return $days;
    }
}
