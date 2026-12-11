<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Domain\Scheduling\AppointmentStatus;
use App\Domain\Scheduling\FreeSlots;
use App\Domain\Scheduling\TimeRange;
use App\Models\Appointment;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Free start times of a salon's stylists on one day, for the booking and moving forms.
 * Reads go through the tenant scope; callers authorise the salon first.
 */
final class SlotFinder
{
    /**
     * @param  Collection<int, User>  $stylists
     * @return list<array{time: string, stylists: list<array{id: int, name: string}>}> one entry per time, with who is free then
     */
    public function freeTimes(Salon $salon, CarbonImmutable $day, int $minutes, Collection $stylists, ?int $ignoreAppointmentId = null): array
    {
        $busy = $this->busyRanges($day, $stylists->pluck('id')->all(), $ignoreAppointmentId);
        $byTime = [];
        foreach ($stylists as $stylist) {
            $slots = FreeSlots::on($day->toDateTimeImmutable(), $salon->openingHours(), $minutes, $busy[$stylist->id] ?? [], CarbonImmutable::now()->toDateTimeImmutable());
            foreach ($slots as $slot) {
                $byTime[$slot->format('H:i')][] = ['id' => $stylist->id, 'name' => $stylist->name];
            }
        }
        ksort($byTime);
        $out = [];
        foreach ($byTime as $time => $free) {
            $out[] = ['time' => (string) $time, 'stylists' => $free];
        }

        return $out;
    }

    /** "Dowolna stylistka": the first active stylist of the salon (by name) who is free at that start, or null. */
    public function firstFreeStylist(SalonService $offer, CarbonImmutable $start): ?User
    {
        $stylists = User::stylistsOf($offer->salon_id)->get(['id', 'name']);
        foreach ($this->freeTimes($offer->salon, $start->startOfDay(), $offer->duration_minutes, $stylists) as $slot) {
            if ($slot['time'] === $start->format('H:i')) {
                return User::query()->findOrFail($slot['stylists'][0]['id']);
            }
        }

        return null;
    }

    /**
     * @param  list<int>  $stylistIds
     * @return array<int, list<TimeRange>>
     */
    private function busyRanges(CarbonImmutable $day, array $stylistIds, ?int $ignoreAppointmentId): array
    {
        // A stylist's visits in any salon count: the exclusion constraint is per stylist, not per salon.
        $visits = Appointment::query()
            ->whereIn('stylist_id', $stylistIds)
            ->where('status', '<>', AppointmentStatus::Cancelled)
            ->where('starts_at', '<', $day->addDay()->startOfDay())
            ->where('ends_at', '>', $day->startOfDay())
            ->when($ignoreAppointmentId !== null, fn ($q) => $q->whereKeyNot($ignoreAppointmentId))
            ->get(['id', 'stylist_id', 'starts_at', 'ends_at']);

        $busy = [];
        foreach ($visits as $visit) {
            $busy[$visit->stylist_id][] = $visit->timeRange();
        }

        return $busy;
    }
}
