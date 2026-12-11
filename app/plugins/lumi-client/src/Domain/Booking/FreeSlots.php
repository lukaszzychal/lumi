<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Booking;

/**
 * Free start times of one day for one or several people ("dowolna osoba"). Each moment appears once, with the people
 * free at that moment in the order given; the app books the first of them, as the A2 wizard does.
 */
final class FreeSlots
{
    /**
     * @param array<int,list<\DateTimeImmutable>> $startsByStaff staff id => free starts
     * @return list<array{start:\DateTimeImmutable,staff:list<int>}> ascending by start, in UTC
     */
    public static function merge(array $startsByStaff): array
    {
        $byMoment = [];
        foreach ($startsByStaff as $staffId => $starts) {
            foreach ($starts as $start) {
                $t = $start->getTimestamp();
                $byMoment[$t] ??= ['start' => $start->setTimezone(new \DateTimeZone('UTC')), 'staff' => []];
                if (!in_array($staffId, $byMoment[$t]['staff'], true)) {
                    $byMoment[$t]['staff'][] = $staffId;
                }
            }
        }
        ksort($byMoment);
        return array_values($byMoment);
    }
}
