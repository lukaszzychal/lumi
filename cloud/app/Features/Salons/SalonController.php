<?php

declare(strict_types=1);

namespace App\Features\Salons;

use App\Domain\Access\Role;
use App\Features\Billing\PlanAllowance;
use App\Http\Controllers\Controller;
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
            'salons' => $user->limitToVisibleSalons(Salon::query(), 'id')->withCount('staff')->orderBy('name')->get()->map(fn (Salon $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'street' => $s->street,
                'city' => $s->city,
                'phone' => $s->phone,
                'staff' => $s->staff_count,
                'hours' => $s->openingHours()->toArray(),
                'canEdit' => Gate::allows('update', $s),
            ]),
            'isOwner' => $user->role === Role::Owner,
            'canCreate' => $create->allowed(),
            'limitMessage' => $create->allowed() || $user->role !== Role::Owner ? null : $create->message(),
            'usage' => $user->tenant ? $this->allowance->usage($user->tenant)['salons'] : null,
        ]);
    }

    public function store(SalonRequest $request): RedirectResponse
    {
        Gate::authorize('create', Salon::class);
        $salon = Salon::create($request->details() + ['opening_hours' => $request->openingHours()]);

        return back()->with('success', 'Dodano salon '.$salon->name.'. Teraz dodaj zespół i usługi.');
    }

    public function update(SalonRequest $request, Salon $salon): RedirectResponse
    {
        Gate::authorize('update', $salon);
        $salon->update($request->details() + ['opening_hours' => $request->openingHours()]);

        return back()->with('success', 'Zapisano salon '.$salon->name.'. Umówione wizyty zostają bez zmian.');
    }
}
