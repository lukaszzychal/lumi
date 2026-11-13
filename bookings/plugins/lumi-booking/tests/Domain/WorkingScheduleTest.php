<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Domain;

use Lumi\Booking\Domain\WorkingSchedule;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class WorkingScheduleTest extends TestCase
{
    private function schedule(array $daysOff = []): WorkingSchedule
    {
        $day = [['09:00', '19:00']];
        return new WorkingSchedule([1 => $day, 4 => $day, 6 => [['09:00', '15:00']], 7 => $day], $daysOff);
    }

    #[Test]
    public function winter_day_converts_local_nine_to_eight_utc(): void
    {
        $w = $this->schedule()->windowsFor('2026-11-05');
        self::assertCount(1, $w);
        self::assertSame('08:00', $w[0]->start->format('H:i'));
        self::assertSame('18:00', $w[0]->end->format('H:i'));
    }

    #[Test]
    public function summer_time_day_uses_plus_two_offset(): void
    {
        $w = $this->schedule()->windowsFor('2026-10-22'); // czwartek, jeszcze czas letni
        self::assertSame('07:00', $w[0]->start->format('H:i'));
    }

    #[Test]
    public function day_after_the_autumn_clock_change_uses_plus_one(): void
    {
        $w = $this->schedule()->windowsFor('2026-10-25'); // niedziela, zmiana czasu o 3:00
        self::assertSame('08:00', $w[0]->start->format('H:i'));
    }

    #[Test]
    public function spring_clock_change_day_starts_at_0700_utc(): void
    {
        $w = $this->schedule()->windowsFor('2027-03-28'); // niedziela, zmiana czasu na letni o 2:00
        self::assertSame('07:00', $w[0]->start->format('H:i'));
    }

    #[Test]
    public function day_off_has_no_windows_and_the_range_is_inclusive(): void
    {
        $s = $this->schedule([['2026-11-05', '2026-11-06']]);
        self::assertSame([], $s->windowsFor('2026-11-05'));
        self::assertSame([], $s->windowsFor('2026-11-06'));
        self::assertCount(1, $s->windowsFor('2026-11-07'));
    }

    #[Test]
    public function day_without_hours_has_no_windows(): void
    {
        self::assertSame([], $this->schedule()->windowsFor('2026-11-03')); // wtorek
    }
}
