<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Domain;

use Lumi\Booking\Domain\AvailabilityCalculator;
use Lumi\Booking\Domain\BookingRejected;
use Lumi\Booking\Domain\BookingRequest;
use Lumi\Booking\Domain\BookingService;
use Lumi\Booking\Domain\RejectionReason;
use Lumi\Booking\Domain\SlotRepository;
use Lumi\Booking\Domain\SlotTaken;
use Lumi\Booking\Tests\Support\FixedClock;
use Lumi\Booking\Tests\Support\Fixtures;
use Lumi\Booking\Tests\Support\InMemorySlotRepository;
use Lumi\Booking\Tests\Support\RacyRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/** Testy rdzenia 2 (czerwone, dopóki autor nie zaimplementuje BookingService::book). */
final class BookingServiceTest extends TestCase
{
    private function svc(SlotRepository $repo): BookingService
    {
        return new BookingService(new AvailabilityCalculator(FixedClock::at('2026-11-04 08:00'), 60), $repo);
    }

    private function req(int $staff, int $service, string $local): BookingRequest
    {
        return new BookingRequest($staff, $service, Fixtures::utc($local));
    }

    #[Test]
    public function books_a_free_slot_and_claims_every_slot_of_the_visit(): void
    {
        $repo = new InMemorySlotRepository();
        $b = $this->svc($repo)->book($this->req(10, 1, '2026-11-05 10:30'), Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule());
        self::assertEquals(Fixtures::utc('2026-11-05 10:30'), $b->visit->start);
        self::assertEquals(Fixtures::utc('2026-11-05 11:30'), $b->visit->end);
        self::assertEquals([Fixtures::utc('2026-11-05 10:30'), Fixtures::utc('2026-11-05 11:00')], $b->claimedSlots);
        self::assertSame(2, $repo->count());
    }

    #[Test]
    public function the_visible_end_excludes_the_buffer_but_the_buffer_still_blocks_slots(): void
    {
        $repo = new InMemorySlotRepository();
        $b = $this->svc($repo)->book($this->req(11, 2, '2026-11-05 09:00'), Fixtures::balayage(), Fixtures::marta(), Fixtures::weekSchedule());
        self::assertEquals(Fixtures::utc('2026-11-05 12:30'), $b->visit->end, '210 min widocznej wizyty');
        self::assertCount(8, $b->claimedSlots, '225 min zajętości = 8 slotów');
        self::assertSame(8, $repo->count());
    }

    #[Test]
    public function rejects_staff_that_does_not_perform_the_service(): void
    {
        $repo = new InMemorySlotRepository();
        try {
            $this->svc($repo)->book($this->req(10, 2, '2026-11-05 10:30'), Fixtures::balayage(), Fixtures::jakub(), Fixtures::weekSchedule());
            self::fail('Oczekiwano BookingRejected');
        } catch (BookingRejected $e) {
            self::assertSame(RejectionReason::StaffDoesNotPerformService, $e->reason);
            self::assertSame(0, $repo->count());
        }
    }

    #[Test]
    public function rejects_a_start_that_is_not_on_the_half_hour_grid(): void
    {
        $repo = new InMemorySlotRepository();
        try {
            $this->svc($repo)->book($this->req(10, 1, '2026-11-05 10:15'), Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule());
            self::fail('Oczekiwano BookingRejected');
        } catch (BookingRejected $e) {
            self::assertSame(RejectionReason::NotOnGrid, $e->reason);
            self::assertSame(0, $repo->count());
        }
    }

    #[Test]
    public function rejects_outside_working_hours_and_on_days_off(): void
    {
        foreach ([[Fixtures::weekSchedule(), '2026-11-05 20:00'], [Fixtures::weekSchedule([['2026-11-05', '2026-11-05']]), '2026-11-05 10:30'], [Fixtures::weekSchedule(), '2026-11-08 10:00']] as [$schedule, $when]) {
            $repo = new InMemorySlotRepository();
            try {
                $this->svc($repo)->book($this->req(10, 1, $when), Fixtures::haircut(), Fixtures::jakub(), $schedule);
                self::fail("Oczekiwano BookingRejected dla $when");
            } catch (BookingRejected $e) {
                self::assertSame(RejectionReason::NotAvailable, $e->reason, $when);
                self::assertSame(0, $repo->count(), $when);
            }
        }
    }

    #[Test]
    public function rejects_a_visit_that_partially_overlaps_an_existing_one(): void
    {
        $repo = new InMemorySlotRepository();
        $service = $this->svc($repo);
        $service->book($this->req(10, 1, '2026-11-05 10:30'), Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule());
        try {
            $service->book($this->req(10, 1, '2026-11-05 10:00'), Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule());
            self::fail('Oczekiwano BookingRejected');
        } catch (BookingRejected $e) {
            self::assertSame(RejectionReason::NotAvailable, $e->reason);
            self::assertSame(2, $repo->count(), 'pierwsza rezerwacja zostaje nietknięta');
        }
    }

    #[Test]
    public function visits_that_touch_end_to_start_are_both_accepted(): void
    {
        $repo = new InMemorySlotRepository();
        $service = $this->svc($repo);
        $service->book($this->req(10, 1, '2026-11-05 10:30'), Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule());
        $service->book($this->req(10, 1, '2026-11-05 11:30'), Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule());
        self::assertSame(4, $repo->count());
    }

    #[Test]
    public function the_same_time_with_another_staff_member_is_free(): void
    {
        $repo = new InMemorySlotRepository();
        $service = $this->svc($repo);
        $service->book($this->req(10, 1, '2026-11-05 10:30'), Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule());
        $service->book($this->req(11, 1, '2026-11-05 10:30'), Fixtures::haircut(), Fixtures::marta(), Fixtures::weekSchedule());
        self::assertSame(4, $repo->count());
    }

    #[Test]
    public function a_race_lost_at_claim_time_surfaces_as_slot_taken(): void
    {
        $repo = new RacyRepository();
        $this->expectException(SlotTaken::class);
        try {
            $this->svc($repo)->book($this->req(10, 1, '2026-11-05 10:30'), Fixtures::haircut(), Fixtures::jakub(), Fixtures::weekSchedule());
        } finally {
            self::assertSame(1, $repo->claimAttempts, 'kontrola przeszła, o wyniku zdecydowało atomowe claim()');
        }
    }
}
