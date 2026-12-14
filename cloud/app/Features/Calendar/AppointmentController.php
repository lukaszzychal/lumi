<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Domain\Scheduling\AppointmentStatus;
use App\Domain\Shared\Money;
use App\Http\Controllers\Controller;
use App\Http\Present;
use App\Http\Removal;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\SalonService;
use App\Models\SmsMessage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** One visit: booking it, showing it, moving it and recording how it ended. */
final class AppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentBook $book,
        private readonly AppointmentOutcome $outcome,
        private readonly SlotFinder $slots,
    ) {}

    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $salon = CalendarQuery::salon($user, $request->integer('salon') ?: null);
        Gate::authorize('book', [Appointment::class, $salon->id]);
        $clientId = $request->integer('klient') ?: null;

        return Inertia::render('Calendar/Book', [
            'salon' => ['id' => $salon->id, 'name' => $salon->name],
            'offers' => $this->offers($salon->id),
            'stylists' => User::stylistsOf($salon->id)->get(['id', 'name']),
            'defaults' => [
                'date' => max(CalendarQuery::day($request->string('data')->toString()), CarbonImmutable::today())->format('Y-m-d'),
                'time' => $request->string('godzina')->toString() ?: null,
                'stylist_id' => $request->integer('stylistka') ?: null,
                'client_id' => $clientId,
            ],
            'client' => $clientId === null ? null : Client::query()->whereKey($clientId)->first(['id', 'first_name', 'last_name']),
        ]);
    }

    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $offer = SalonService::query()->with('salon', 'service')->findOrFail($request->integer('salon_service_id'));
        Gate::authorize('book', [Appointment::class, $offer->salon_id]);
        $client = Client::query()->findOrFail($request->integer('client_id'));
        $start = $request->start();
        $stylist = $request->filled('stylist_id')
            ? User::query()->findOrFail($request->integer('stylist_id'))
            : $this->slots->firstFreeStylist($offer, $start)
                ?? throw ValidationException::withMessages(['time' => 'O tej godzinie nikt nie jest już wolny. Wybierz inną godzinę.']);

        $visit = $this->rejectionsAsErrors(fn () => $this->book->book($offer, $stylist, $client, $start, $request->input('notes'), $user));
        if ($client->email !== null) {
            Mail::to($client->email)->queue(new AppointmentBookedMail($visit));
        }

        return redirect('/kalendarz?salon='.$visit->salon_id.'&data='.Present::date($visit->starts_at))
            ->with('success', 'Wizyta zapisana: '.$offer->service->name.', '.Present::local($visit->starts_at)->format('d.m H:i').'.');
    }

    public function show(Request $request, Appointment $appointment): Response
    {
        Gate::authorize('view', $appointment);
        /** @var User $user */
        $user = $request->user();
        $appointment->load(['client', 'service:id,name', 'stylist:id,name', 'salon:id,name']);
        $open = $appointment->status === AppointmentStatus::Booked;

        return Inertia::render('Calendar/Visit', [
            'visit' => VisitRow::from($appointment) + [
                'salon' => $appointment->salon->name,
                'salonId' => $appointment->salon_id,
                'notes' => $appointment->notes,
                'clientId' => $appointment->client_id,
                'clientPhone' => $appointment->client->phoneNumber()?->display(),
            ],
            'stylists' => User::stylistsOf($appointment->salon_id)->get(['id', 'name']),
            'offers' => $open ? $this->offers($appointment->salon_id) : [],
            'offerId' => SalonService::query()->where('salon_id', $appointment->salon_id)->where('service_id', $appointment->service_id)->value('id'),
            'removal' => Gate::allows('delete', $appointment)
                ? Removal::delete("/wizyty/{$appointment->id}", 'tę odwołaną wizytę')->blockedBy(self::deletionBlockedBecause($appointment))->toArray()
                : null,
            'back' => $this->backTo($user, $appointment),
            'can' => [
                'edit' => $open && Gate::allows('move', $appointment),
                'cancel' => $open && Gate::allows('cancel', $appointment),
                'close' => $open && Gate::allows('close', $appointment),
                'seeClient' => Gate::allows('view', $appointment->client),
            ],
        ]);
    }

    /** Edit a booked visit: service, stylist, time (from the slot picker) and note. */
    public function update(MoveAppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        $stylist = User::query()->findOrFail($request->integer('stylist_id'));
        $offer = $request->filled('salon_service_id')
            ? SalonService::query()->findOrFail($request->integer('salon_service_id'))
            : SalonService::query()->where('salon_id', $appointment->salon_id)->where('service_id', $appointment->service_id)->firstOrFail();
        $notes = $request->has('notes') ? $request->input('notes') : $appointment->notes;
        $this->rejectionsAsErrors(fn () => $this->book->change($appointment, $offer, $stylist, $request->start(), $notes === null ? null : (string) $notes));

        return back()->with('success', 'Zapisano zmiany wizyty.');
    }

    /** Only a cancelled visit without SMS history may disappear; everything else is history. */
    public function destroy(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('delete', $appointment);
        $blocked = self::deletionBlockedBecause($appointment);
        if ($blocked !== null) {
            return back()->with('error', $blocked);
        }
        $appointment->delete();

        return redirect('/kalendarz?salon='.$appointment->salon_id.'&data='.Present::date($appointment->starts_at))->with('success', 'Usunięto odwołaną wizytę.');
    }

    private static function deletionBlockedBecause(Appointment $appointment): ?string
    {
        return match (true) {
            $appointment->status !== AppointmentStatus::Cancelled => 'Usunąć można tylko odwołaną wizytę; pozostałe są historią salonu (raporty, magazyn).',
            SmsMessage::query()->where('appointment_id', $appointment->id)->exists() => 'Do tej wizyty wysłano SMS, więc zostaje w historii.',
            default => null,
        };
    }

    public function close(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('view', $appointment);
        $data = $request->validate(['status' => ['required', Rule::enum(AppointmentStatus::class)->except([AppointmentStatus::Booked])]]);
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
     * @param  callable(): Appointment  $change
     */
    private function rejectionsAsErrors(callable $change): Appointment
    {
        try {
            return $change();
        } catch (SlotTaken|BookingRejected $e) {
            throw ValidationException::withMessages(['time' => $e->getMessage()]);
        }
    }

    /**
     * Where "back" leads from a visit: a stylist has no salon calendar, so she returns to her day.
     *
     * @return array{href: string, label: string}
     */
    private function backTo(User $user, Appointment $appointment): array
    {
        $date = Present::date($appointment->starts_at);

        return Gate::forUser($user)->allows('useCalendar', Appointment::class)
            ? ['href' => '/kalendarz?salon='.$appointment->salon_id.'&data='.$date, 'label' => 'Wróć do kalendarza']
            : ['href' => '/moj-dzien?data='.$date, 'label' => 'Wróć do mojego dnia'];
    }

    /** @return list<array{id: int, name: string, category: string, minutes: int, price: string}> bookable services, archived ones left out */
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
}
