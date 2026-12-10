<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Stats;

/**
 * Aggregated numbers for the salon owner over whole Warsaw weeks ending with the current one.
 * Only counts and sums leave this class: no names, addresses or single visits.
 */
final class OwnerStats
{
    private const ZONE = 'Europe/Warsaw';
    private const TOP_SERVICES = 5;

    /**
     * @param list<VisitRecord> $records all visits, also from before the range (needed for returning clients)
     * @return array{
     *   from:string, to:string, weeks:list<array{week:string,visits:int}>, visits:int, revenue:int,
     *   returning_rate:?float, cancellation_rate:?float,
     *   top_services:list<array{service:string,visits:int}>, hours:list<array{hour:int,visits:int}>
     * }
     */
    public static function compute(array $records, int $weeks, \DateTimeImmutable $now): array
    {
        if ($weeks < 1 || $weeks > 52) {
            throw new \InvalidArgumentException('Between 1 and 52 weeks.');
        }
        $zone = new \DateTimeZone(self::ZONE);
        $to = $now->setTimezone($zone)->modify('monday next week')->setTime(0, 0);
        $from = $to->modify('-' . $weeks . ' weeks');
        $inRange = array_values(array_filter($records, static fn (VisitRecord $r): bool => $r->start >= $from && $r->start < $to));
        $held = array_values(array_filter($inRange, static fn (VisitRecord $r): bool => !$r->cancelled));

        return [
            'from' => $from->format('Y-m-d'),
            'to' => $to->modify('-1 day')->format('Y-m-d'),
            'weeks' => self::perWeek($held, $from, $weeks, $zone),
            'visits' => count($held),
            'revenue' => array_sum(array_map(static fn (VisitRecord $r): int => $r->end <= $now ? $r->price : 0, $held)),
            'returning_rate' => self::returningRate($records, $held, $from),
            'cancellation_rate' => $inRange === [] ? null : round(1 - count($held) / count($inRange), 3),
            'top_services' => self::topServices($held),
            'hours' => self::busiestHours($held, $zone),
        ];
    }

    /**
     * @param list<VisitRecord> $held
     * @return list<array{week:string,visits:int}>
     */
    private static function perWeek(array $held, \DateTimeImmutable $from, int $weeks, \DateTimeZone $zone): array
    {
        $counts = [];
        for ($i = 0; $i < $weeks; $i++) {
            $counts[$from->modify("+{$i} weeks")->format('Y-m-d')] = 0;
        }
        foreach ($held as $r) {
            $counts[$r->start->setTimezone($zone)->modify('monday this week')->format('Y-m-d')]++;
        }
        $out = [];
        foreach ($counts as $week => $visits) {
            $out[] = ['week' => $week, 'visits' => $visits];
        }
        return $out;
    }

    /**
     * Share of the clients seen in the range who had come before: an earlier held visit, also before the range.
     * @param list<VisitRecord> $all
     * @param list<VisitRecord> $held
     */
    private static function returningRate(array $all, array $held, \DateTimeImmutable $from): ?float
    {
        $firstInRange = [];
        foreach ($held as $r) {
            $first = $firstInRange[$r->customerKey] ?? null;
            $firstInRange[$r->customerKey] = $first === null || $r->start < $first ? $r->start : $first;
        }
        if ($firstInRange === []) {
            return null;
        }
        $returning = [];
        foreach ($all as $r) {
            if (!$r->cancelled && isset($firstInRange[$r->customerKey]) && $r->start < $firstInRange[$r->customerKey]) {
                $returning[$r->customerKey] = true;
            }
        }
        // A second visit inside the range also makes a returning client.
        $perClient = array_count_values(array_map(static fn (VisitRecord $r): string => $r->customerKey, $held));
        foreach ($perClient as $key => $n) {
            if ($n > 1) {
                $returning[$key] = true;
            }
        }
        return round(count($returning) / count($firstInRange), 3);
    }

    /**
     * @param list<VisitRecord> $held
     * @return list<array{service:string,visits:int}>
     */
    private static function topServices(array $held): array
    {
        $counts = array_count_values(array_map(static fn (VisitRecord $r): string => $r->service, $held));
        $rows = [];
        foreach ($counts as $service => $visits) {
            $rows[] = ['service' => (string) $service, 'visits' => $visits];
        }
        usort($rows, static fn (array $a, array $b): int => [$b['visits'], $a['service']] <=> [$a['visits'], $b['service']]);
        return array_slice($rows, 0, self::TOP_SERVICES);
    }

    /**
     * Visit starts per Warsaw hour, every hour between the first and the last busy one (gaps shown as zero).
     * @param list<VisitRecord> $held
     * @return list<array{hour:int,visits:int}>
     */
    private static function busiestHours(array $held, \DateTimeZone $zone): array
    {
        if ($held === []) {
            return [];
        }
        $counts = array_count_values(array_map(static fn (VisitRecord $r): int => (int) $r->start->setTimezone($zone)->format('G'), $held));
        $out = [];
        for ($h = min(array_keys($counts)); $h <= max(array_keys($counts)); $h++) {
            $out[] = ['hour' => $h, 'visits' => $counts[$h] ?? 0];
        }
        return $out;
    }
}
