<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use DateTimeImmutable;

/**
 * Start times a visit of a given length can take on one day for one stylist: on the 15-minute grid, inside opening
 * hours, not in the past and clear of her other visits. It mirrors BookingRules and the exclusion constraint, so the
 * picker only offers what the server will accept; the server still checks again (two desks can pick the same slot).
 */
final class FreeSlots
{
    /**
     * @param  list<TimeRange>  $busy  the stylist's visits that occupy the chair that day
     * @return list<DateTimeImmutable>
     */
    public static function on(DateTimeImmutable $day, OpeningHours $hours, int $minutes, array $busy, DateTimeImmutable $now): array
    {
        $open = $hours->forDay($day);
        if ($open === null || $minutes <= 0) {
            return [];
        }
        $start = self::atTime($day, $open[0]);
        $offGrid = ((int) $start->format('i')) % BookingRules::GRID_MINUTES;
        if ($offGrid !== 0) {
            // A salon opening at 9:10 takes its first visit at 9:15, like BookingRules demands.
            $start = $start->modify('+'.(BookingRules::GRID_MINUTES - $offGrid).' minutes');
        }
        $close = self::atTime($day, $open[1]);

        $slots = [];
        for ($slot = $start; $slot->modify("+{$minutes} minutes") <= $close; $slot = $slot->modify('+'.BookingRules::GRID_MINUTES.' minutes')) {
            if ($slot < $now) {
                continue;
            }
            $visit = TimeRange::startingAt($slot, $minutes);
            if (! self::clashes($visit, $busy)) {
                $slots[] = $slot;
            }
        }

        return $slots;
    }

    /** @param list<TimeRange> $busy */
    private static function clashes(TimeRange $visit, array $busy): bool
    {
        foreach ($busy as $taken) {
            if ($visit->overlaps($taken)) {
                return true;
            }
        }

        return false;
    }

    private static function atTime(DateTimeImmutable $day, string $time): DateTimeImmutable
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $day->setTime($h, $m);
    }
}
