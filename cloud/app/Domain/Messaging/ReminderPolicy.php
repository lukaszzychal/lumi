<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use DateTimeImmutable;

/**
 * When and what to text before a visit. One reminder, about a day ahead; visits booked at the last minute get none,
 * because the client has just talked to the salon.
 */
final class ReminderPolicy
{
    public const HOURS_AHEAD = 24;

    /** Visits created less than this before their start get no reminder. */
    public const MIN_LEAD_HOURS = 3;

    public static function isDue(DateTimeImmutable $visitStart, DateTimeImmutable $bookedAt, DateTimeImmutable $now): bool
    {
        $hoursToVisit = ($visitStart->getTimestamp() - $now->getTimestamp()) / 3600;
        $lead = ($visitStart->getTimestamp() - $bookedAt->getTimestamp()) / 3600;

        return $hoursToVisit > 0 && $hoursToVisit <= self::HOURS_AHEAD && $lead >= self::MIN_LEAD_HOURS;
    }

    public static function text(string $salonName, DateTimeImmutable $visitStart, string $serviceName): string
    {
        $days = ['', 'pon.', 'wt.', 'śr.', 'czw.', 'pt.', 'sob.', 'niedz.'];
        $day = $days[(int) $visitStart->format('N')];

        return sprintf(
            '%s: przypominamy o wizycie %s %s o %s (%s). Zmiana terminu: zadzwoń do salonu.',
            $salonName,
            $day,
            $visitStart->format('d.m'),
            $visitStart->format('H:i'),
            $serviceName,
        );
    }
}
