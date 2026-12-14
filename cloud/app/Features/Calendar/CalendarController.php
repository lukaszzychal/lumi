<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Domain\Access\Role;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Salon;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** The two day views: a salon's calendar for the front desk and "Mój dzień" for a stylist. */
final class CalendarController extends Controller
{
    /** Day view of one salon: stylists as columns. On phones the page shows the same data as a list. */
    public function day(Request $request): Response
    {
        Gate::authorize('useCalendar', Appointment::class);
        /** @var User $user */
        $user = $request->user();
        $salon = CalendarQuery::salon($user, $request->integer('salon') ?: null);
        $date = CalendarQuery::day($request->string('data')->toString());

        $visits = Appointment::query()
            ->with(['client:id,first_name,last_name', 'service:id,name'])
            ->where('salon_id', $salon->id)
            ->where('starts_at', '>=', $date->startOfDay())
            ->where('starts_at', '<', $date->addDay()->startOfDay())
            ->orderBy('starts_at')
            ->get();
        // Active stylists, plus anyone deactivated who still has visits that day (their column must not vanish).
        $stylists = User::query()->where('salon_id', $salon->id)->where('role', Role::Stylist)
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $visits->pluck('stylist_id')))
            ->orderBy('name')->get(['id', 'name']);

        return Inertia::render('Calendar/Day', [
            'salon' => ['id' => $salon->id, 'name' => $salon->name],
            'salons' => $user->limitToVisibleSalons(Salon::query()->open(), 'id')->orderBy('name')->get(['id', 'name']),
            'date' => $date->format('Y-m-d'),
            'hours' => $salon->openingHours()->forDay($date->toDateTimeImmutable()),
            'stylists' => $stylists,
            'visits' => $visits->map(fn (Appointment $a) => VisitRow::from($a))->values(),
            'canBook' => Gate::allows('book', [Appointment::class, $salon->id]),
        ]);
    }

    /** "Mój dzień": the stylist's own visits, phone first. */
    public function myDay(Request $request): Response
    {
        Gate::authorize('viewOwnDay', Appointment::class);
        /** @var User $user */
        $user = $request->user();
        $date = CalendarQuery::day($request->string('data')->toString());

        $visits = Appointment::query()
            ->with(['client:id,first_name,last_name,notes', 'service:id,name'])
            ->where('stylist_id', $user->id)
            ->where('starts_at', '>=', $date->startOfDay())
            ->where('starts_at', '<', $date->addDay()->startOfDay())
            ->orderBy('starts_at')
            ->get();

        return Inertia::render('Calendar/MyDay', [
            'date' => $date->format('Y-m-d'),
            'visits' => $visits->map(fn (Appointment $a) => VisitRow::from($a) + ['clientNotes' => $a->client->notes])->values(),
            'bookedMinutes' => $visits->filter(fn (Appointment $a) => $a->status->occupiesChair())->sum(fn (Appointment $a) => $a->timeRange()->minutes()),
            // An empty day points to her next working day instead of a dead end.
            'nextVisitDay' => $visits->isEmpty() ? $this->nextVisitDay($user, $date) : null,
        ]);
    }

    private function nextVisitDay(User $user, CarbonImmutable $after): ?string
    {
        $next = Appointment::query()
            ->where('stylist_id', $user->id)
            ->where('starts_at', '>=', $after->addDay()->startOfDay())
            ->orderBy('starts_at')
            ->value('starts_at');

        return $next === null ? null : CarbonImmutable::parse($next)->format('Y-m-d');
    }
}
