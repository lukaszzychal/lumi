<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Domain\Scheduling\AppointmentStatus;
use App\Features\Inventory\Stockroom;
use App\Models\Appointment;
use App\Models\ServiceConsumable;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Closes a visit: completed, cancelled or a no-show. Completing writes the service's consumables
 * to the stock ledger in the same transaction, so stock and calendar never disagree.
 */
final class AppointmentOutcome
{
    public function __construct(private readonly Stockroom $stockroom) {}

    public function record(Appointment $appointment, AppointmentStatus $next, User $actor): void
    {
        if (! $appointment->status->canMoveTo($next)) {
            throw new BookingRejected(['Ta wizyta ma już zapisany wynik.']);
        }

        DB::transaction(function () use ($appointment, $next, $actor): void {
            // Lock the visit so two clicks on "Zakończ" cannot both write usage.
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            if (! $locked->status->canMoveTo($next)) {
                throw new BookingRejected(['Ta wizyta ma już zapisany wynik.']);
            }
            $locked->update(['status' => $next]);

            if ($next === AppointmentStatus::Completed) {
                $consumables = ServiceConsumable::query()->where('service_id', $locked->service_id)->get();
                foreach ($consumables as $consumable) {
                    $this->stockroom->useForVisit($locked, $consumable->product_id, $consumable->quantity, $actor);
                }
            }
            $appointment->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
