<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/** Wynik udanej rezerwacji: widoczny przedział wizyty oraz sloty zajęte w kalendarzu (z przerwą). */
final readonly class Booking
{
    /** @param list<\DateTimeImmutable> $claimedSlots */
    public function __construct(
        public int $staffId,
        public int $serviceId,
        public TimeRange $visit,
        public array $claimedSlots,
    ) {
    }
}
