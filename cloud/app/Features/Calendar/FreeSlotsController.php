<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\SalonService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Free start times for the booking and moving forms (JSON). Either ?usluga= (new visit) or ?wizyta= (move:
 * same service and length, the visit's own time counts as free). Optional ?stylistka=; without it every
 * active stylist of the salon is considered.
 */
final class FreeSlotsController extends Controller
{
    public function __construct(private readonly SlotFinder $slots) {}

    public function __invoke(Request $request): JsonResponse
    {
        // Coarse check first (ADR 0005), the salon or visit is checked once the input is known.
        Gate::authorize('useCalendar', Appointment::class);
        $data = $request->validate([
            'usluga' => ['required_without:wizyta', 'integer'],
            'wizyta' => ['required_without:usluga', 'integer'],
            'data' => ['required', 'date_format:Y-m-d'],
            'stylistka' => ['nullable', 'integer'],
        ]);
        if (isset($data['wizyta'])) {
            $appointment = Appointment::query()->findOrFail((int) $data['wizyta']);
            Gate::authorize('move', $appointment);
            $salon = $appointment->salon;
            // Editing the visit with another service: that service's duration, the visit itself does not block.
            $minutes = isset($data['usluga'])
                ? SalonService::query()->where('salon_id', $salon->id)->findOrFail((int) $data['usluga'])->duration_minutes
                : $appointment->timeRange()->minutes();
            $ignore = $appointment->id;
        } else {
            $offer = SalonService::query()->with('salon')->findOrFail((int) $data['usluga']);
            Gate::authorize('book', [Appointment::class, $offer->salon_id]);
            $salon = $offer->salon;
            $minutes = $offer->duration_minutes;
            $ignore = null;
        }
        $day = CarbonImmutable::createFromFormat('Y-m-d', $data['data'])->startOfDay();
        $past = $day->lt(CarbonImmutable::today());
        $stylists = User::stylistsOf($salon->id)
            ->when(isset($data['stylistka']), fn ($q) => $q->whereKey((int) $data['stylistka']))
            ->get(['id', 'name']);

        return response()->json([
            'date' => $day->format('Y-m-d'),
            'closed' => ! $salon->openingHours()->isOpenOn($day->toDateTimeImmutable()),
            'past' => $past,
            'minutes' => $minutes,
            'slots' => $past ? [] : $this->slots->freeTimes($salon, $day, $minutes, $stylists, $ignore),
        ]);
    }
}
