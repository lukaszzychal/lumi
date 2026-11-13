<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Domain;

use Lumi\Booking\Domain\AvailabilityCalculator;
use Lumi\Booking\Domain\Service;
use Lumi\Booking\Domain\Staff;
use Lumi\Booking\Domain\WorkingSchedule;
use Lumi\Booking\Tests\Support\FixedClock;
use Lumi\Booking\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/** Testy rdzenia 1 (czerwone, dopóki autor nie zaimplementuje AvailabilityCalculator::freeStarts). */
final class AvailabilityCalculatorTest extends TestCase
{
    /** @param list<\DateTimeImmutable> $starts @return list<string> godziny lokalne Warszawy */
    private function local(array $starts): array
    {
        $zone = new \DateTimeZone('Europe/Warsaw');
        return array_map(static fn (\DateTimeImmutable $d) => $d->setTimezone($zone)->format('H:i'), $starts);
    }

    private function calc(string $now = '2026-11-04 08:00', int $notice = 60): AvailabilityCalculator
    {
        return new AvailabilityCalculator(FixedClock::at($now), $notice);
    }

    #[Test]
    public function empty_day_offers_every_half_hour_start_that_fits_the_window(): void
    {
        $starts = $this->calc()->freeStarts(Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule(), '2026-11-05', []);
        self::assertCount(19, $starts);
        self::assertSame('09:00', $this->local($starts)[0]);
        self::assertSame('18:00', $this->local($starts)[18]);
        self::assertSame('08:00', $starts[0]->format('H:i'), 'wynik jest w UTC');
    }

    #[Test]
    public function occupied_slots_remove_every_start_that_would_overlap_them(): void
    {
        $occupied = [Fixtures::utc('2026-11-05 10:00'), Fixtures::utc('2026-11-05 10:30')];
        $starts = $this->local($this->calc()->freeStarts(Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule(), '2026-11-05', $occupied));
        self::assertCount(16, $starts);
        self::assertContains('09:00', $starts, '09:00-10:00 kończy się przed zajętym slotem');
        self::assertNotContains('09:30', $starts, '09:30-10:30 wchodzi w zajęty slot 10:00');
        self::assertNotContains('10:00', $starts);
        self::assertNotContains('10:30', $starts);
        self::assertContains('11:00', $starts, 'wizyta zaczynająca się dokładnie po zajętym czasie jest dozwolona');
    }

    #[Test]
    public function buffer_after_the_service_must_also_fit_in_the_window(): void
    {
        $service = new Service(3, 'Strzyżenie z przerwą', 60, 15); // 75 min = 3 sloty = 90 min
        $staff = new Staff(12, 'Test', [3]);
        $starts = $this->local($this->calc()->freeStarts($service, $staff, Fixtures::weekSchedule(), '2026-11-05', []));
        self::assertSame('17:30', end($starts), '17:30 + 90 min = 19:00, a 18:00 już się nie mieści');
        self::assertCount(18, $starts);
    }

    #[Test]
    public function long_service_with_buffer_rounds_up_to_slots(): void
    {
        $starts = $this->local($this->calc()->freeStarts(Fixtures::balayage(), Fixtures::marta(), Fixtures::weekSchedule(), '2026-11-05', []));
        self::assertSame('15:00', end($starts), '210 + 15 = 225 min = 8 slotów = 240 min; 15:00 + 4 h = 19:00');
        self::assertCount(13, $starts);
    }

    #[Test]
    public function saturday_window_is_shorter(): void
    {
        $starts = $this->local($this->calc()->freeStarts(Fixtures::balayage(), Fixtures::marta(), Fixtures::weekSchedule(), '2026-11-07', []));
        self::assertSame(['09:00', '09:30', '10:00', '10:30', '11:00'], $starts, 'okno 9-15 = 6 h, usługa 4 h');
    }

    #[Test]
    public function service_longer_than_the_window_has_no_starts(): void
    {
        $service = new Service(4, 'Maraton', 720);
        self::assertSame([], $this->calc()->freeStarts($service, new Staff(13, 'T', [4]), Fixtures::weekSchedule(), '2026-11-05', []));
    }

    #[Test]
    public function staff_that_does_not_perform_the_service_has_no_starts(): void
    {
        self::assertSame([], $this->calc()->freeStarts(Fixtures::balayage(), Fixtures::jakub(), Fixtures::weekSchedule(), '2026-11-05', []));
    }

    #[Test]
    public function day_off_has_no_starts_but_the_next_day_does(): void
    {
        $schedule = Fixtures::weekSchedule([['2026-11-05', '2026-11-05']]);
        self::assertSame([], $this->calc()->freeStarts(Fixtures::haircut(), Fixtures::jakub(), $schedule, '2026-11-05', []));
        self::assertNotSame([], $this->calc()->freeStarts(Fixtures::haircut(), Fixtures::jakub(), $schedule, '2026-11-06', []));
    }

    #[Test]
    public function closed_day_has_no_starts(): void
    {
        self::assertSame([], $this->calc()->freeStarts(Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule(), '2026-11-08', [])); // niedziela
    }

    #[Test]
    public function minimum_notice_hides_starts_that_are_too_soon(): void
    {
        $starts = $this->local($this->calc('2026-11-04 08:30', 60)->freeStarts(Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule(), '2026-11-04', []));
        self::assertSame('09:30', $starts[0], '08:30 + 60 min = 09:30, wcześniejsze startu nie ma');
    }

    #[Test]
    public function start_exactly_at_now_plus_notice_is_allowed(): void
    {
        $starts = $this->local($this->calc('2026-11-04 08:00', 60)->freeStarts(Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule(), '2026-11-04', []));
        self::assertSame('09:00', $starts[0]);
    }

    #[Test]
    public function past_days_have_no_starts(): void
    {
        self::assertSame([], $this->calc('2026-11-06 12:00')->freeStarts(Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule(), '2026-11-05', []));
    }

    #[Test]
    public function autumn_clock_change_day_keeps_a_ten_hour_window_in_utc_offsets(): void
    {
        $sunday = new WorkingSchedule([7 => [['09:00', '19:00']]]);
        $starts = $this->calc('2026-10-20 08:00')->freeStarts(Fixtures::haircut(), Fixtures::jakub(), $sunday, '2026-10-25', []);
        self::assertCount(19, $starts);
        self::assertSame('08:00', $starts[0]->format('H:i'), '25.10.2026 po zmianie czasu: 09:00 lokalnie = 08:00 UTC');
        self::assertSame('09:00', $this->local($starts)[0]);
    }

    #[Test]
    public function spring_clock_change_day_starts_at_0700_utc(): void
    {
        $sunday = new WorkingSchedule([7 => [['09:00', '19:00']]]);
        $starts = $this->calc('2027-03-20 08:00')->freeStarts(Fixtures::haircut(), Fixtures::jakub(), $sunday, '2027-03-28', []);
        self::assertCount(19, $starts);
        self::assertSame('07:00', $starts[0]->format('H:i'));
    }

    #[Test]
    public function results_are_sorted_ascending_without_duplicates(): void
    {
        $starts = $this->calc()->freeStarts(Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule(), '2026-11-05', [Fixtures::utc('2026-11-05 13:00'), Fixtures::utc('2026-11-05 13:00')]);
        $sorted = $starts;
        usort($sorted, static fn ($a, $b) => $a <=> $b);
        self::assertEquals($sorted, $starts);
        self::assertSame(count($starts), count(array_unique(array_map(static fn ($d) => $d->getTimestamp(), $starts))));
    }
}
