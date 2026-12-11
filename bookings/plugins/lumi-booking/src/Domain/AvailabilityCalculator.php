<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/**
 * RDZEŃ LOGIKI 1 (ADR 0005): wolne godziny rozpoczęcia wizyty w danym dniu.
 *
 *
 * Reguły do zaimplementowania (testy w tests/Domain/AvailabilityCalculatorTest.php opisują je przykładami):
 *  1. Osoba musi wykonywać usługę (Staff::performs), inaczej wynik pusty.
 *  2. Start leży na siatce 30 min (SlotGrid) i w całości mieści się w oknie pracy z grafiku dla tego dnia
 *     (WorkingSchedule::windowsFor). Do okna muszą się zmieścić ZAJĘTE SLOTY, czyli usługa + przerwa
 *     (Service::occupiedMinutes) zaokrąglone w górę do slotów (SlotGrid::slotCount * 30 min), a nie sam
 *     czas usługi. Przykład: 210 + 15 = 225 min zajmuje 8 slotów = 240 min.
 *  3. Zajęty jest każdy slot z $occupiedSlots; wolny start to taki, którego WSZYSTKIE sloty
 *     (SlotGrid::slotsFor(start, occupiedMinutes)) są wolne.
 *  4. Start musi być nie wcześniej niż „teraz + minimalny czas wyprzedzenia” ($minNoticeMinutes).
 *  5. Dzień wolny (urlop) = brak okien = wynik pusty (załatwia WorkingSchedule).
 *  6. Wynik: początki wizyt w UTC, rosnąco, bez powtórzeń.
 */
final class AvailabilityCalculator
{
    /** The salon's minimum notice for a booking; the REST API and the customer app (A4) use it. */
    public const DEFAULT_NOTICE_MINUTES = 60;

    public function __construct(
        private readonly Clock $clock,
        private readonly int $minNoticeMinutes = self::DEFAULT_NOTICE_MINUTES,
    ) {
    }

    /**
     * @param string $localDate data lokalna salonu, np. "2026-11-05"
     * @param list<\DateTimeImmutable> $occupiedSlots zajęte sloty pracownika (UTC)
     * @return list<\DateTimeImmutable> wolne początki wizyt (UTC), rosnąco
     */
    public function freeStarts(
        Service $service,
        Staff $staff,
        WorkingSchedule $schedule,
        string $localDate,
        array $occupiedSlots,
    ): array {
        // Reguła 1: osoba musi wykonywać usługę.
        if (!$staff->performs($service)) {
            return [];
        }

        $stepSeconds = SlotGrid::INTERVAL_MINUTES * 60;
        // Reguła 2: kalendarz blokują sloty (usługa + przerwa, zaokrąglone w górę do 30 min), nie sam czas usługi.
        $needSeconds = SlotGrid::slotCount($service->occupiedMinutes()) * $stepSeconds;
        // Reguła 4: najwcześniejszy dozwolony start to „teraz + minimalne wyprzedzenie”.
        $earliest = $this->clock->now()->getTimestamp() + $this->minNoticeMinutes * 60;

        // Reguła 3: zbiór zajętych slotów (po znaczniku czasu), żeby sprawdzenie było szybkie.
        $taken = [];
        foreach ($occupiedSlots as $slot) {
            $taken[$slot->getTimestamp()] = true;
        }

        $starts = [];
        // Reguła 5: dzień wolny albo brak pracy daje zero okien, więc pętla nie wykona się wcale.
        foreach ($schedule->windowsFor($localDate) as $window) {
            $from = $window->start->getTimestamp();
            $to = $window->end->getTimestamp();
            // Pierwszy start na siatce 30 min nie wcześniej niż początek okna (okno może zaczynać się np. o 09:15).
            $first = (int) (ceil($from / $stepSeconds) * $stepSeconds);

            for ($start = $first; $start + $needSeconds <= $to; $start += $stepSeconds) {
                if ($start < $earliest) {
                    continue;
                }
                if ($this->allSlotsFree($start, $needSeconds, $stepSeconds, $taken)) {
                    $starts[$start] = new \DateTimeImmutable('@' . $start); // klucz = znacznik czasu: brak powtórzeń przy nakładających się oknach
                }
            }
        }

        // Reguła 6: rosnąco, w UTC (DateTimeImmutable z '@' ma strefę +00:00).
        ksort($starts);
        return array_values($starts);
    }

    /** @param array<int,true> $taken zajęte sloty (znaczniki czasu) */
    private function allSlotsFree(int $start, int $needSeconds, int $stepSeconds, array $taken): bool
    {
        for ($offset = 0; $offset < $needSeconds; $offset += $stepSeconds) {
            if (isset($taken[$start + $offset])) {
                return false;
            }
        }
        return true;
    }
}
