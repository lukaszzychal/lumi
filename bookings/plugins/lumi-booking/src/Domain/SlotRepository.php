<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/** Port: zajętość slotów. Adapter WordPress używa tabeli (staff_id, slot_start) z kluczem głównym (ADR 0002). */
interface SlotRepository
{
    /**
     * Zajęte sloty pracownika w przedziale.
     *
     * @return list<\DateTimeImmutable> początki slotów w UTC
     */
    public function occupiedSlots(int $staffId, TimeRange $range): array;

    /**
     * Zajmuje WSZYSTKIE podane sloty albo żadnego (atomowo, w jednej transakcji).
     *
     * @param list<\DateTimeImmutable> $slots
     * @throws SlotTaken gdy którykolwiek slot jest już zajęty; wtedy nic nie zostaje zapisane
     */
    public function claim(int $staffId, array $slots): void;

    /** @param list<\DateTimeImmutable> $slots */
    public function release(int $staffId, array $slots): void;
}
