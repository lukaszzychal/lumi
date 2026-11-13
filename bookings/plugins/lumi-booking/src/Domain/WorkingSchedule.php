<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/**
 * Grafik pracy jednej osoby: godziny tygodniowe (czas lokalny salonu) i dni wolne (urlopy).
 * Zamienia lokalne godziny na przedziały UTC, z poprawną obsługą zmiany czasu.
 */
final class WorkingSchedule
{
    /**
     * @param array<int, list<array{0:string,1:string}>> $weekly dzień tygodnia ISO (1 = poniedziałek ... 7 = niedziela) => okna ["09:00","19:00"] w czasie lokalnym
     * @param list<array{0:string,1:string}> $daysOff dni wolne włącznie, daty lokalne ["2026-11-10","2026-11-12"]
     */
    public function __construct(
        private array $weekly,
        private array $daysOff = [],
        private \DateTimeZone $zone = new \DateTimeZone('Europe/Warsaw'),
    ) {
    }

    public function zone(): \DateTimeZone
    {
        return $this->zone;
    }

    /**
     * Okna pracy w podanym dniu lokalnym jako przedziały UTC (pusto, gdy dzień wolny albo nie pracuje).
     *
     * @return list<TimeRange>
     */
    public function windowsFor(string $localDate): array
    {
        foreach ($this->daysOff as [$from, $to]) {
            if ($localDate >= $from && $localDate <= $to) {
                return [];
            }
        }
        $isoDay = (int) (new \DateTimeImmutable($localDate, $this->zone))->format('N');
        $windows = [];
        foreach ($this->weekly[$isoDay] ?? [] as [$from, $to]) {
            $windows[] = new TimeRange(
                new \DateTimeImmutable("$localDate $from", $this->zone),
                new \DateTimeImmutable("$localDate $to", $this->zone),
            );
        }
        return $windows;
    }
}
