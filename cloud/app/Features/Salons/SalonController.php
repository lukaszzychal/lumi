<?php

declare(strict_types=1);

namespace App\Features\Salons;

use App\Domain\Access\Role;
use App\Features\Billing\PlanAllowance;
use App\Http\Controllers\Controller;
use App\Http\Removal;
use App\Models\Salon;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class SalonController extends Controller
{
    public function __construct(private readonly PlanAllowance $allowance) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Salon::class);
        /** @var User $user */
        $user = $request->user();
        $create = Gate::inspect('create', Salon::class);

        return Inertia::render('Salons/Index', [
            'salons' => $user->limitToVisibleSalons(Salon::query(), 'id')->withCount('staff')->orderByRaw('closed_at IS NOT NULL')->orderBy('name')->get()->map(fn (Salon $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'street' => $s->street,
                'city' => $s->city,
                'phone' => $s->phoneNumber()->display(),
                'staff' => $s->staff_count,
                'hours' => $s->openingHours()->toArray(),
                'canEdit' => Gate::allows('update', $s) && ! $s->isClosed(),
                'closed' => $s->isClosed(),
                'demo' => $s->is_demo,
                'canReopen' => $s->isClosed() && Gate::allows('delete', $s),
                'removal' => Gate::allows('delete', $s) && ! $s->isClosed() ? $this->removal($s)->toArray() : null,
            ]),
            'isOwner' => $user->role === Role::Owner,
            'canCreate' => $create->allowed(),
            'limitMessage' => $create->allowed() || $user->role !== Role::Owner ? null : $create->message(),
            'usage' => $user->tenant ? $this->allowance->usage($user->tenant)['salons'] : null,
        ]);
    }

    public function store(SalonRequest $request): RedirectResponse
    {
        $salon = Salon::create($request->details() + ['opening_hours' => $request->openingHours()]);

        return back()->with('success', 'Dodano salon '.$salon->name.'. Teraz dodaj zespół i usługi.');
    }

    public function destroy(Salon $salon, SalonClosure $closure): RedirectResponse
    {
        Gate::authorize('delete', $salon);
        try {
            $deleted = $closure->remove($salon);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $deleted
            ? 'Usunięto salon '.$salon->name.'.'
            : 'Salon '.$salon->name.' ma historię wizyt i magazynu, więc został zamknięty zamiast usunięty: historia i raporty zostają.');
    }

    public function reopen(Salon $salon): RedirectResponse
    {
        Gate::authorize('delete', $salon);
        $tenant = $salon->tenant;
        if (! $this->allowance->canAddSalon($tenant)) {
            return back()->with('error', $tenant->plan->salonLimitMessage());
        }
        $salon->forceFill(['closed_at' => null])->save();

        return back()->with('success', 'Salon '.$salon->name.' znowu działa.');
    }

    private function removal(Salon $salon): Removal
    {
        $url = "/salony/{$salon->id}";
        $removal = SalonClosure::hasHistory($salon)
            ? Removal::instead($url, 'Zamknij salon', "Zamknąć salon {$salon->name}? Zniknie z kalendarzy i formularzy; historia wizyt, magazynu i raporty zostają.", 'Ma historię: zostanie zamknięty, nie usunięty.')
            : Removal::delete($url, "salon {$salon->name}");

        return $removal->blockedBy(SalonClosure::blockedBecause($salon));
    }

    public function update(SalonRequest $request, Salon $salon): RedirectResponse
    {
        $salon->update($request->details() + ['opening_hours' => $request->openingHours()]);

        return back()->with('success', 'Zapisano salon '.$salon->name.'. Umówione wizyty zostają bez zmian.');
    }
}
