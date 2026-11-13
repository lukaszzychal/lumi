<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/** Żądanie rezerwacji (bez danych osobowych klientki: te trzyma adapter). $start w UTC. */
final readonly class BookingRequest
{
    public function __construct(
        public int $staffId,
        public int $serviceId,
        public \DateTimeImmutable $start,
    ) {
    }
}
