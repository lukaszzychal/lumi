<?php

declare(strict_types=1);

namespace App\Features\Team;

use App\Domain\Access\Role;
use App\Domain\Messaging\PhoneNumber;
use App\Features\Billing\PlanAllowance;
use App\Http\Controllers\Controller;
use App\Http\Removal;
use App\Models\Salon;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class TeamController extends Controller
{
    public function __construct(private readonly TeamRoster $roster, private readonly PlanAllowance $allowance) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);
        /** @var User $user */
        $user = $request->user();
        $people = User::query()->with('salon:id,name')
            ->when($user->role !== Role::Owner, fn ($q) => $q->where('salon_id', $user->salon_id))
            ->orderByDesc('is_active')->orderBy('role')->orderBy('name')->get();

        $canAdd = Gate::inspect('create', User::class);
        $reactivationBlocked = $this->roster->reactivationBlockedBecause($user);

        return Inertia::render('Team/Index', [
            'people' => $people->map(fn (User $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'email' => $p->email,
                'phone' => $p->phone === null ? null : PhoneNumber::fromInput($p->phone)->display(),
                'role' => $p->role?->value,
                'roleLabel' => $p->role?->label(),
                'salonId' => $p->salon_id,
                'salon' => $p->salon_id === null ? 'Cała sieć' : $p->salon->name,
                'active' => $p->is_active,
                'demo' => $p->is_demo,
                'self' => $p->id === $user->id,
                'canEdit' => Gate::allows('update', $p),
                'removal' => Gate::allows('update', $p) ? $this->removal($user, $p)->toArray() : null,
                'reactivation' => ! $p->is_active && Gate::allows('update', $p) ? ['blocked' => $reactivationBlocked] : null,
            ]),
            'salons' => $user->limitToVisibleSalons(Salon::query()->open(), 'id')->orderBy('name')->get(['id', 'name']),
            'roles' => array_map(fn (Role $r) => ['value' => $r->value, 'label' => $r->label()], TeamPolicy::assignableRoles($user)),
            'usage' => $user->tenant ? $this->allowance->usage($user->tenant)['staff'] : null,
            'canAdd' => $canAdd->allowed(),
            'limitMessage' => $canAdd->allowed() ? null : $canAdd->message(),
        ]);
    }

    public function store(TeamMemberRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $person = $this->refusalsAsErrors(fn () => $this->roster->add($user, $request->member()));

        return back()->with('success', 'Dodano do zespołu: '.$person->name.'.');
    }

    public function update(TeamMemberRequest $request, User $member): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $member = $this->refusalsAsErrors(fn () => $this->roster->update($user, $member, $request->member()));

        return back()->with('success', 'Zapisano: '.$member->name.($member->is_active ? '.' : ' (konto wyłączone).'));
    }

    public function destroy(Request $request, User $member): RedirectResponse
    {
        Gate::authorize('update', $member);
        /** @var User $user */
        $user = $request->user();
        try {
            $deleted = $this->roster->remove($user, $member);
        } catch (TeamChangeRefused $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $deleted
            ? 'Usunięto z zespołu: '.$member->name.'.'
            : $member->name.' ma wizyty w historii, więc konto zostało wyłączone zamiast usunięte.');
    }

    public function reactivate(Request $request, User $member): RedirectResponse
    {
        Gate::authorize('update', $member);
        /** @var User $user */
        $user = $request->user();
        if ($member->is_active) {
            return back();
        }
        try {
            $this->roster->reactivate($user, $member);
        } catch (TeamChangeRefused $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Włączono konto: '.$member->name.'. Znowu się loguje i przyjmuje wizyty.');
    }

    private function removal(User $actor, User $member): Removal
    {
        $url = "/zespol/{$member->id}";
        $removal = ! $member->is_active
            ? Removal::delete($url, "konto osoby {$member->name}")
            : (TeamRoster::hasVisits($member)
                ? Removal::instead($url, 'Wyłącz konto', "Wyłączyć konto osoby {$member->name}? Nie zaloguje się ani nie przyjmie wizyt; jej wizyty zostają w historii.", 'Ma wizyty w historii: konto zostanie wyłączone, nie usunięte.')
                : Removal::delete($url, "konto osoby {$member->name}"));
        if (! $member->is_active && TeamRoster::hasVisits($member)) {
            return $removal->blockedBy('Ma wizyty w historii, więc nie da się go usunąć; można je włączyć.');
        }

        return $removal->blockedBy(TeamRoster::removalBlockedBecause($actor, $member));
    }

    /**
     * @param  callable(): User  $change
     */
    private function refusalsAsErrors(callable $change): User
    {
        try {
            return $change();
        } catch (TeamChangeRefused $refused) {
            throw ValidationException::withMessages([$refused->field => $refused->getMessage()]);
        }
    }
}
