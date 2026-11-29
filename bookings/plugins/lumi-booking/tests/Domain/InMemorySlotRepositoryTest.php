<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Domain;

use Lumi\Booking\Domain\SlotTaken;
use Lumi\Booking\Tests\Support\Fixtures;
use Lumi\Booking\Tests\Support\InMemorySlotRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/** Sprawdza sam fake: jego atomowość musi odpowiadać tabeli z kluczem głównym (ADR 0002). */
final class InMemorySlotRepositoryTest extends TestCase
{
    #[Test]
    public function claim_is_all_or_nothing(): void
    {
        $repo = new InMemorySlotRepository();
        $repo->claim(10, [Fixtures::utc('2026-11-05 10:30')]);
        try {
            $repo->claim(10, [Fixtures::utc('2026-11-05 10:00'), Fixtures::utc('2026-11-05 10:30')]);
            self::fail('Oczekiwano SlotTaken');
        } catch (SlotTaken) {
            self::assertSame(1, $repo->count(), 'wolny slot 10:00 nie może zostać zajęty, gdy 10:30 jest zajęty');
        }
    }

    #[Test]
    public function slots_of_different_staff_do_not_collide(): void
    {
        $repo = new InMemorySlotRepository();
        $repo->claim(10, [Fixtures::utc('2026-11-05 10:30')]);
        $repo->claim(11, [Fixtures::utc('2026-11-05 10:30')]);
        self::assertSame(2, $repo->count());
    }
}
