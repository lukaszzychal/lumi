<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/**
 * RDZEŃ LOGIKI 2 (ADR 0002 i 0005): zajęcie terminu bez podwójnych rezerwacji.
 *
 *
 * Kroki do zaimplementowania:
 *  1. Osoba wykonuje usługę, inaczej BookingRejected(StaffDoesNotPerformService).
 *  2. Start jest na siatce 30 min (SlotGrid::isAligned), inaczej BookingRejected(NotOnGrid).
 *  3. Start jest na liście wolnych godzin z AvailabilityCalculator::freeStarts dla dnia lokalnego startu
 *     (sloty zajęte pobierz z SlotRepository::occupiedSlots), inaczej BookingRejected(NotAvailable).
 *  4. Zajmij WSZYSTKIE sloty rezerwacji (SlotGrid::slotsFor(start, occupiedMinutes)) przez SlotRepository::claim.
 *     Kontrola z kroku 3 NIE wystarcza: między nią a zapisem ktoś może zająć termin, więc o ostatecznym
 *     rozstrzygnięciu decyduje atomowe claim(); jego wyjątek SlotTaken przepuszczamy dalej.
 *  5. Zwróć Booking: widoczny przedział = [start, start + durationMinutes), sloty = te zajęte w kroku 4.
 */
final class BookingService
{
    public function __construct(
        private readonly AvailabilityCalculator $availability,
        private readonly SlotRepository $slots,
    ) {
    }

    /**
     * @throws BookingRejected gdy reguła domenowa odrzuca żądanie
     * @throws SlotTaken gdy termin został zajęty między kontrolą a zapisem
     */
    public function book(BookingRequest $request, Service $service, Staff $staff, WorkingSchedule $schedule): Booking
    {
        // Krok 1: osoba wykonuje usługę.
        if (!$staff->performs($service)) {
            throw new BookingRejected(RejectionReason::StaffDoesNotPerformService);
        }
        // Krok 2: start na siatce 30 min.
        if (!SlotGrid::isAligned($request->start)) {
            throw new BookingRejected(RejectionReason::NotOnGrid);
        }

        // Krok 3: start musi być na liście wolnych godzin dnia lokalnego, w którym zaczyna się wizyta.
        $zone = $schedule->zone();
        $localDate = $request->start->setTimezone($zone)->format('Y-m-d');
        $dayStart = new \DateTimeImmutable($localDate . ' 00:00', $zone);
        $occupied = $this->slots->occupiedSlots($staff->id, new TimeRange($dayStart, $dayStart->modify('+1 day')));
        $free = $this->availability->freeStarts($service, $staff, $schedule, $localDate, $occupied);
        if (!$this->contains($free, $request->start)) {
            throw new BookingRejected(RejectionReason::NotAvailable);
        }

        // Krok 4: zajmujemy WSZYSTKIE sloty (usługa + przerwa) atomowo. Kontrola z kroku 3 mogła się zdezaktualizować,
        // więc rozstrzyga claim(): przy kolizji rzuca SlotTaken, a nie zapisuje nic (wyjątek przepuszczamy dalej).
        $claimed = SlotGrid::slotsFor($request->start, $service->occupiedMinutes());
        $this->slots->claim($staff->id, $claimed);

        // Krok 5: widoczny przedział to sam czas usługi (bez przerwy), sloty to te zajęte w kroku 4.
        $visit = new TimeRange($request->start, $request->start->modify('+' . $service->durationMinutes . ' minutes'));
        return new Booking($staff->id, $service->id, $visit, $claimed);
    }

    /** @param list<\DateTimeImmutable> $moments */
    private function contains(array $moments, \DateTimeImmutable $needle): bool
    {
        foreach ($moments as $moment) {
            if ($moment->getTimestamp() === $needle->getTimestamp()) {
                return true;
            }
        }
        return false;
    }
}
