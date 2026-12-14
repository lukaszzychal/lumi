<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use DateTimeImmutable;

/**
 * Checks a new or moved visit before it reaches the database. Overlaps are NOT checked here:
 * the exclusion constraint in PostgreSQL is the single source of truth for "one chair, one client".
 */
final class BookingRules
{
    /** Visits start on a 15-minute grid, which keeps the calendar readable. */
    public const GRID_MINUTES = 15;

    /** @return list<string> problems in Polish, empty when the visit can be booked */
    public static function problems(TimeRange $visit, OpeningHours $hours, DateTimeImmutable $now): array
    {
        $problems = [];
        if ($visit->start < $now) {
            $problems[] = 'Nie można umówić wizyty w przeszłości.';
        }
        if (((int) $visit->start->format('i')) % self::GRID_MINUTES !== 0) {
            $problems[] = 'Wizyta zaczyna się o pełnym kwadransie.';
        }
        if (! $hours->isOpenOn($visit->start)) {
            $problems[] = 'Salon jest tego dnia zamknięty.';
        } elseif (! $hours->covers($visit)) {
            $problems[] = 'Wizyta musi się zmieścić w godzinach otwarcia salonu.';
        }

        return $problems;
    }
}
