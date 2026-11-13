<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/** Usługa: czas trwania widoczny dla klientki oraz przerwa po usłudze (sprzątanie, schnięcie), która też blokuje kalendarz. */
final readonly class Service
{
    public function __construct(
        public int $id,
        public string $name,
        public int $durationMinutes,
        public int $bufferMinutes = 0,
    ) {
        if ($durationMinutes < 1 || $bufferMinutes < 0) {
            throw new \InvalidArgumentException('Czas usługi musi być dodatni, a przerwa nieujemna.');
        }
    }

    /** Ile minut kalendarza zajmuje usługa razem z przerwą. */
    public function occupiedMinutes(): int
    {
        return $this->durationMinutes + $this->bufferMinutes;
    }
}
