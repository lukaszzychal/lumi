<?php

declare(strict_types=1);

namespace App\Features\Salons;

use App\Domain\Scheduling\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Removing a salon. One with history (visits, stock movements, clients) is closed: it keeps its history
 * and reports but leaves calendars, forms and the plan's salon count. An empty one is deleted.
 */
final class SalonClosure
{
    /** Why the salon can be neither deleted nor closed now, or null. */
    public static function blockedBecause(Salon $salon): ?string
    {
        if ($salon->is_demo) {
            return 'Salon demo: nie można go usunąć ani zamknąć.';
        }
        $staff = User::query()->where('salon_id', $salon->id)->where('is_active', true)->count();
        if ($staff > 0) {
            return "Najpierw przenieś albo wyłącz zespół salonu ({$staff} os.).";
        }
        $upcoming = Appointment::query()->where('salon_id', $salon->id)->where('status', AppointmentStatus::Booked)->where('starts_at', '>', now())->count();
        if ($upcoming > 0) {
            return "Najpierw przenieś albo odwołaj umówione wizyty ({$upcoming}).";
        }

        return null;
    }

    public static function hasHistory(Salon $salon): bool
    {
        return Appointment::query()->where('salon_id', $salon->id)->exists()
            || StockMovement::query()->where('salon_id', $salon->id)->exists()
            || Client::query()->where('salon_id', $salon->id)->exists()
            || User::query()->where('salon_id', $salon->id)->exists();
    }

    /** @return bool true when deleted, false when closed because of its history */
    public function remove(Salon $salon): bool
    {
        $blocked = self::blockedBecause($salon);
        if ($blocked !== null) {
            throw new \DomainException($blocked);
        }
        if (self::hasHistory($salon)) {
            $salon->forceFill(['closed_at' => now()])->save();

            return false;
        }
        DB::transaction(function () use ($salon): void {
            SalonService::query()->where('salon_id', $salon->id)->delete();
            StockLevel::query()->where('salon_id', $salon->id)->delete();
            $salon->delete();
        });

        return true;
    }
}
