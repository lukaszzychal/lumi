<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Domain;

use Lumi\Booking\Domain\SlotGrid;
use Lumi\Booking\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SlotGridTest extends TestCase
{
    #[Test]
    public function slot_count_rounds_up(): void
    {
        self::assertSame(2, SlotGrid::slotCount(60));
        self::assertSame(3, SlotGrid::slotCount(75));
        self::assertSame(8, SlotGrid::slotCount(225));
    }

    #[Test]
    public function aligned_means_on_the_half_hour(): void
    {
        self::assertTrue(SlotGrid::isAligned(Fixtures::utc('2026-11-05 10:30')));
        self::assertFalse(SlotGrid::isAligned(Fixtures::utc('2026-11-05 10:15')));
    }

    #[Test]
    public function slots_for_a_booking_start_at_the_start_and_step_by_30_minutes(): void
    {
        $slots = SlotGrid::slotsFor(Fixtures::utc('2026-11-05 10:30'), 75);
        self::assertCount(3, $slots);
        self::assertEquals(Fixtures::utc('2026-11-05 10:30'), $slots[0]);
        self::assertEquals(Fixtures::utc('2026-11-05 11:30'), $slots[2]);
    }
}
