<?php

declare(strict_types=1);

namespace App\Domain\Reporting;

/**
 * Share of a stylist's available time taken by visits. Available time is the salon's opening hours on the days
 * the stylist works there (MVP: every open day), so 100 % means a fully booked chair.
 */
final class Utilisation
{
    public static function percent(int $bookedMinutes, int $availableMinutes): int
    {
        if ($availableMinutes <= 0) {
            return 0;
        }

        return (int) round(min($bookedMinutes, $availableMinutes) * 100 / $availableMinutes);
    }
}
