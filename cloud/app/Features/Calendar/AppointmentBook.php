<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Domain\Access\Role;
use App\Domain\Scheduling\AppointmentStatus;
use App\Domain\Scheduling\BookingRules;
use App\Domain\Scheduling\TimeRange;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\SalonService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Books and moves visits. The overlap check is the exclusion constraint in PostgreSQL;
 * this class turns its violation into a sentence for the person at the desk.
 */
final class AppointmentBook
{
    private const EXCLUSION_VIOLATION = '23P01';

    // Two inserts that wait on each other's exclusion check can deadlock; PostgreSQL then aborts one of them.
    private const DEADLOCK = '40P01';

    private const ATTEMPTS = 3;

    public function book(SalonService $offer, User $stylist, Client $client, CarbonImmutable $start, ?string $notes, User $actor): Appointment
    {
        $range = TimeRange::startingAt($start->toDateTimeImmutable(), $offer->duration_minutes);
        $this->assertBookable($offer, $stylist, $range, null);

        return $this->guardOverlap(function () use ($offer, $stylist, $client, $range, $notes, $actor): Appointment {
            return Appointment::create([
                'salon_id' => $offer->salon_id,
                'stylist_id' => $stylist->id,
                'client_id' => $client->id,
                'service_id' => $offer->service_id,
                'starts_at' => CarbonImmutable::instance($range->start),
                'ends_at' => CarbonImmutable::instance($range->end),
                'price_grosz' => $offer->price_grosz,
                'status' => AppointmentStatus::Booked,
                'notes' => $notes,
                'created_by' => $actor->id,
            ]);
        });
    }

    public function move(Appointment $appointment, User $stylist, CarbonImmutable $start): Appointment
    {
        $this->assertStillBooked($appointment);
        $range = TimeRange::startingAt($start->toDateTimeImmutable(), $appointment->timeRange()->minutes());
        $offer = SalonService::query()
            ->where('salon_id', $appointment->salon_id)
            ->where('service_id', $appointment->service_id)
            ->firstOrFail();
        $this->assertBookable($offer, $stylist, $range, $appointment);

        return $this->guardOverlap(function () use ($appointment, $stylist, $range): Appointment {
            // Locked and checked again: a "Zakończona" clicked meanwhile must not be rescheduled.
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            $this->assertStillBooked($locked);
            $locked->forceFill([
                'stylist_id' => $stylist->id,
                'starts_at' => CarbonImmutable::instance($range->start),
                'ends_at' => CarbonImmutable::instance($range->end),
                'reminder_claimed_at' => null, // a moved visit deserves a fresh reminder
            ])->save();
            $appointment->setRawAttributes($locked->getAttributes(), true);

            return $appointment;
        });
    }

    private function assertStillBooked(Appointment $appointment): void
    {
        if ($appointment->status !== AppointmentStatus::Booked) {
            throw new BookingRejected(['Można przenieść tylko umówioną wizytę.']);
        }
    }

    private function assertBookable(SalonService $offer, User $stylist, TimeRange $range, ?Appointment $existing): void
    {
        $problems = BookingRules::problems($range, $offer->salon->openingHours(), CarbonImmutable::now()->toDateTimeImmutable());
        if (! $offer->is_active || $offer->service->isArchived()) {
            $problems[] = 'Ta usługa nie jest teraz dostępna w tym salonie.';
        }
        if ($stylist->role !== Role::Stylist || $stylist->salon_id !== $offer->salon_id || ! $stylist->is_active) {
            $problems[] = 'Wybrana osoba nie przyjmuje klientów w tym salonie.';
        }
        if ($problems !== []) {
            throw new BookingRejected($problems);
        }
    }

    /**
     * @template T
     *
     * @param  \Closure(): T  $write
     * @return T
     */
    private function guardOverlap(\Closure $write): mixed
    {
        try {
            // Savepoint, so a violation inside an outer transaction (tests, callers) does not poison it.
            // A deadlocked attempt is retried; the retry then meets the winner's row and fails with 23P01.
            return DB::transaction($write, self::ATTEMPTS);
        } catch (QueryException $e) {
            // A deadlock that outlives the retries still means another booking holds the slot.
            if (in_array($e->getCode(), [self::EXCLUSION_VIOLATION, self::DEADLOCK], true)) {
                throw new SlotTaken;
            }
            throw $e;
        }
    }
}
