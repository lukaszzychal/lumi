<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Domain\Access\Role;
use App\Domain\Scheduling\AppointmentStatus;
use App\Domain\Scheduling\BookingRules;
use App\Domain\Shared\Money;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class CalendarController extends Controller
{
    public function __construct(
        private readonly AppointmentBook $book,
        private readonly AppointmentOutcome $outcome,
        private readonly SlotFinder $slots,
    ) {}

    /** Day view of one salon: stylists as columns. On phones the page shows the same data as a list. */
    public function day(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->role?->managesFrontDesk(), 403);
        $salon = $this->salonFor($user, $request->integer('salon') ?: null);
        $date = $this->dateFrom($request->string('data')->toString());
        $hours = $salon->openingHours()->forDay($date->toDateTimeImmutable());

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
            'salons' => $user->limitToVisibleSalons(Salon::query(), 'id')->orderBy('name')->get(['id', 'name']),
            'date' => $date->format('Y-m-d'),
            'hours' => $hours,
            'stylists' => $stylists,
            'visits' => $visits->map(fn (Appointment $a) => self::visitRow($a))->values(),
            'canBook' => Gate::allows('book', [Appointment::class, $salon->id]),
        ]);
    }

    /** "Mój dzień": the stylist's own visits, phone first. */
    public function myDay(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->role === Role::Stylist, 403);
        $date = $this->dateFrom($request->string('data')->toString());

        $visits = Appointment::query()
            ->with(['client:id,first_name,last_name,notes', 'service:id,name'])
            ->where('stylist_id', $user->id)
            ->where('starts_at', '>=', $date->startOfDay())
            ->where('starts_at', '<', $date->addDay()->startOfDay())
            ->orderBy('starts_at')
            ->get();

        return Inertia::render('Calendar/MyDay', [
            'date' => $date->format('Y-m-d'),
            'visits' => $visits->map(fn (Appointment $a) => self::visitRow($a) + ['clientNotes' => $a->client->notes])->values(),
            'bookedMinutes' => $visits->filter(fn (Appointment $a) => $a->status->occupiesChair())->sum(fn (Appointment $a) => $a->timeRange()->minutes()),
        ]);
    }

    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $salon = $this->salonFor($user, $request->integer('salon') ?: null);
        Gate::authorize('book', [Appointment::class, $salon->id]);

        return Inertia::render('Calendar/Book', [
            'salon' => ['id' => $salon->id, 'name' => $salon->name],
            'offers' => $this->offers($salon->id),
            'stylists' => User::stylistsOf($salon->id)->get(['id', 'name']),
            'today' => CarbonImmutable::today()->format('Y-m-d'),
            'defaults' => [
                'date' => max($this->dateFrom($request->string('data')->toString()), CarbonImmutable::today())->format('Y-m-d'),
                'time' => $request->string('godzina')->toString() ?: null,
                'stylist_id' => $request->integer('stylistka') ?: null,
                'client_id' => $request->integer('klient') ?: null,
            ],
            'client' => $request->integer('klient') ? Client::query()->whereKey($request->integer('klient'))->first(['id', 'first_name', 'last_name']) : null,
            'gridMinutes' => BookingRules::GRID_MINUTES,
        ]);
    }

    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $offer = SalonService::query()->with('salon', 'service')->findOrFail($request->integer('salon_service_id'));
        Gate::authorize('book', [Appointment::class, $offer->salon_id]);
        $client = Client::query()->findOrFail($request->integer('client_id'));
        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', $request->string('date').' '.$request->string('time'));
        $stylist = $request->filled('stylist_id')
            ? User::query()->findOrFail($request->integer('stylist_id'))
            : $this->anyFreeStylist($offer, $start);

        try {
            $visit = $this->book->book($offer, $stylist, $client, $start, $request->input('notes'), $user);
        } catch (SlotTaken|BookingRejected $e) {
            throw ValidationException::withMessages(['time' => $e->getMessage()]);
        }

        if ($client->email !== null) {
            Mail::to($client->email)->queue(new AppointmentBookedMail($visit));
        }

        return redirect('/kalendarz?salon='.$visit->salon_id.'&data='.$visit->starts_at->format('Y-m-d'))
            ->with('success', 'Wizyta zapisana: '.$offer->service->name.', '.$visit->starts_at->format('d.m H:i').'.');
    }

    public function show(Request $request, Appointment $appointment): Response
    {
        Gate::authorize('view', $appointment);
        /** @var User $user */
        $user = $request->user();
        $appointment->load(['client', 'service:id,name', 'stylist:id,name', 'salon:id,name']);

        return Inertia::render('Calendar/Visit', [
            'visit' => self::visitRow($appointment) + [
                'salon' => $appointment->salon->name,
                'salonId' => $appointment->salon_id,
                'notes' => $appointment->notes,
                'clientId' => $appointment->client_id,
                'clientPhone' => $appointment->client->phoneNumber()?->display(),
            ],
            'stylists' => User::stylistsOf($appointment->salon_id)->get(['id', 'name']),
            'today' => CarbonImmutable::today()->format('Y-m-d'),
            'back' => self::backTo($user, $appointment),
            'can' => [
                'move' => Gate::allows('move', $appointment) && $appointment->status === AppointmentStatus::Booked,
                'cancel' => Gate::allows('cancel', $appointment) && $appointment->status === AppointmentStatus::Booked,
                'close' => Gate::allows('close', $appointment) && $appointment->status === AppointmentStatus::Booked,
                'seeClient' => Gate::allows('view', $appointment->client),
            ],
        ]);
    }

    public function move(MoveAppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('move', $appointment);
        $stylist = User::query()->findOrFail($request->integer('stylist_id'));
        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', $request->string('date').' '.$request->string('time'));

        try {
            $this->book->move($appointment, $stylist, $start);
        } catch (SlotTaken|BookingRejected $e) {
            throw ValidationException::withMessages(['time' => $e->getMessage()]);
        }

        return back()->with('success', 'Wizyta przeniesiona.');
    }

    public function close(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:completed,no_show,cancelled']]);
        $next = AppointmentStatus::from($data['status']);
        Gate::authorize($next === AppointmentStatus::Cancelled ? 'cancel' : 'close', $appointment);
        /** @var User $user */
        $user = $request->user();

        try {
            $this->outcome->record($appointment, $next, $user);
        } catch (BookingRejected $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Zapisano: '.$next->label().'.');
    }

    /**
     * Free start times for the booking and moving forms (JSON). Either ?usluga= (new visit) or ?wizyta= (move:
     * same service and length, the visit's own time counts as free). Optional ?stylistka=; without it every
     * active stylist of the salon is considered.
     */
    public function slots(Request $request): JsonResponse
    {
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
            $minutes = $appointment->timeRange()->minutes();
            $ignore = $appointment->id;
        } else {
            $offer = SalonService::query()->with('salon')->findOrFail((int) $data['usluga']);
            Gate::authorize('book', [Appointment::class, $offer->salon_id]);
            $salon = $offer->salon;
            $minutes = $offer->duration_minutes;
            $ignore = null;
        }
        $day = CarbonImmutable::createFromFormat('Y-m-d', $data['data'])->startOfDay();
        $stylists = User::stylistsOf($salon->id)
            ->when(isset($data['stylistka']), fn ($q) => $q->whereKey((int) $data['stylistka']))
            ->get(['id', 'name']);

        return response()->json([
            'date' => $day->format('Y-m-d'),
            'closed' => ! $salon->openingHours()->isOpenOn($day->toDateTimeImmutable()),
            'past' => $day->lt(CarbonImmutable::today()),
            'minutes' => $minutes,
            'slots' => $day->lt(CarbonImmutable::today()) ? [] : $this->slots->freeTimes($salon, $day, $minutes, $stylists, $ignore),
        ]);
    }

    /**
     * Where "back" leads from a visit: a stylist has no salon calendar, so she returns to her day.
     *
     * @return array{href: string, label: string}
     */
    public static function backTo(User $user, Appointment $appointment): array
    {
        $date = $appointment->starts_at->timezone('Europe/Warsaw')->format('Y-m-d');

        return $user->role?->managesFrontDesk() === true
            ? ['href' => '/kalendarz?salon='.$appointment->salon_id.'&data='.$date, 'label' => 'Wróć do kalendarza']
            : ['href' => '/moj-dzien?data='.$date, 'label' => 'Wróć do mojego dnia'];
    }

    /** "Dowolna stylistka": the first stylist (by name) who is free at that time. */
    private function anyFreeStylist(SalonService $offer, CarbonImmutable $start): User
    {
        $free = $this->slots->freeTimes($offer->salon, $start->startOfDay(), $offer->duration_minutes, User::stylistsOf($offer->salon_id)->get(['id', 'name']));
        foreach ($free as $slot) {
            if ($slot['time'] === $start->format('H:i')) {
                return User::query()->findOrFail($slot['stylists'][0]['id']);
            }
        }
        throw ValidationException::withMessages(['time' => 'O tej godzinie nikt nie jest już wolny. Wybierz inną godzinę.']);
    }

    /** @return array<string, mixed> */
    public static function visitRow(Appointment $a): array
    {
        return [
            'id' => $a->id,
            'stylistId' => $a->stylist_id,
            'stylist' => $a->relationLoaded('stylist') ? $a->stylist->name : null,
            'client' => $a->client->fullName(),
            'service' => $a->service->name,
            'start' => $a->starts_at->timezone('Europe/Warsaw')->format('H:i'),
            'end' => $a->ends_at->timezone('Europe/Warsaw')->format('H:i'),
            'date' => $a->starts_at->timezone('Europe/Warsaw')->format('Y-m-d'),
            'minutes' => $a->timeRange()->minutes(),
            'status' => $a->status->value,
            'statusLabel' => $a->status->label(),
            'price' => Money::format($a->price_grosz),
        ];
    }

    /** @return list<array{id: int, name: string, minutes: int, price: string}> */
    private function offers(int $salonId): array
    {
        return SalonService::query()->with('service:id,name,category')
            ->where('salon_id', $salonId)->where('is_active', true)
            ->whereHas('service', fn ($q) => $q->whereNull('archived_at'))
            ->get()
            ->sortBy(fn (SalonService $o) => $o->service->category.$o->service->name)
            ->map(fn (SalonService $o) => [
                'id' => $o->id,
                'name' => $o->service->name,
                'category' => $o->service->category,
                'minutes' => $o->duration_minutes,
                'price' => Money::format($o->price_grosz),
            ])->values()->all();
    }

    private function salonFor(User $user, ?int $requested): Salon
    {
        if ($requested !== null && $user->canSeeSalon($requested)) {
            return Salon::query()->findOrFail($requested);
        }
        if ($user->salon_id !== null) {
            return Salon::query()->findOrFail($user->salon_id);
        }

        return Salon::query()->orderBy('name')->firstOrFail();
    }

    private function dateFrom(string $input): CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $input) === 1) {
            return CarbonImmutable::createFromFormat('Y-m-d', $input)->startOfDay();
        }

        return CarbonImmutable::today();
    }
}
