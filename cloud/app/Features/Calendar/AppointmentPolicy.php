<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Domain\Access\Role;
use App\Models\Appointment;
use App\Models\User;

/**
 * Tenant isolation is done by the global scope (another chain's visit is a 404 before a policy runs);
 * policies decide who inside the chain may do what.
 */
final class AppointmentPolicy
{
    /** The salon calendar and booking: everybody at the front desk (reception, managers, the owner). */
    public function useCalendar(User $user): bool
    {
        return $user->role?->managesFrontDesk() === true;
    }

    /** "Mój dzień": people who take appointments. */
    public function viewOwnDay(User $user): bool
    {
        return $user->role?->takesAppointments() === true;
    }

    public function view(User $user, Appointment $appointment): bool
    {
        if ($user->role === Role::Stylist) {
            return $appointment->stylist_id === $user->id;
        }

        return $user->canSeeSalon($appointment->salon_id);
    }

    public function book(User $user, int $salonId): bool
    {
        return $this->useCalendar($user) && $user->canSeeSalon($salonId);
    }

    public function move(User $user, Appointment $appointment): bool
    {
        return $this->book($user, $appointment->salon_id);
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $this->move($user, $appointment);
    }

    /** Deleting a cancelled visit: whoever runs the salon (owner, its manager). */
    public function delete(User $user, Appointment $appointment): bool
    {
        return $user->role?->runsSalon() === true && $user->canSeeSalon($appointment->salon_id);
    }

    /** Stylists close their own visits (done or no-show); the desk can close any visit in its salon. */
    public function close(User $user, Appointment $appointment): bool
    {
        return $this->view($user, $appointment);
    }
}
