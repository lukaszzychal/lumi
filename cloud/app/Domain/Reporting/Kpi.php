<?php

declare(strict_types=1);

namespace App\Domain\Reporting;

/** Headline numbers of the reports screen and the dashboard, defined once. */
final class Kpi
{
    /** Revenue per completed visit, in grosze (rounded down: money is never invented). */
    public static function averageTicket(int $revenueGrosze, int $completedVisits): int
    {
        return $completedVisits > 0 ? intdiv($revenueGrosze, $completedVisits) : 0;
    }

    /** No-shows as a share of visits that were due (completed plus no-show), in whole percent. */
    public static function noShowRate(int $noShows, int $completedVisits): int
    {
        $due = $noShows + $completedVisits;

        return $due > 0 ? (int) round($noShows * 100 / $due) : 0;
    }
}
