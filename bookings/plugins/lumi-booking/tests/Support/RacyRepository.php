<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Support;

use Lumi\Booking\Domain\SlotRepository;
use Lumi\Booking\Domain\SlotTaken;
use Lumi\Booking\Domain\TimeRange;

/** Symuluje wyścig: kontrola widzi pusty kalendarz, ale w chwili zapisu ktoś już zajął termin. */
final class RacyRepository implements SlotRepository
{
    public int $claimAttempts = 0;

    public function occupiedSlots(int $staffId, TimeRange $range): array
    {
        return [];
    }

    public function claim(int $staffId, array $slots): void
    {
        $this->claimAttempts++;
        throw new SlotTaken('Ktoś był szybszy.');
    }

    public function release(int $staffId, array $slots): void
    {
    }
}
