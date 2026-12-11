<?php

declare(strict_types=1);

namespace App\Features\Team;

use App\Domain\Access\Role;
use App\Domain\Messaging\PhoneNumber;
use App\Features\Billing\PlanAllowance;
use App\Http\Controllers\Controller;
use App\Models\Salon;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class TeamController extends Controller
{
    public function __construct(private readonly TeamPolicy $policy, private readonly PlanAllowance $allowance) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);
        /** @var User $user */
        $user = $request->user();
        $people = User::query()->with('salon:id,name')
            ->when($user->role !== Role::Owner, fn ($q) => $q->where('salon_id', $user->salon_id))
            ->orderByDesc('is_active')->orderBy('role')->orderBy('name')->get();

        $canAdd = Gate::inspect('create', [User::class, Role::Stylist, $user->salon_id ?? Salon::query()->value('id')]);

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
            ]),
            'salons' => $user->limitToVisibleSalons(Salon::query(), 'id')->orderBy('name')->get(['id', 'name']),
            'roles' => collect($user->role === Role::Owner ? [Role::Owner, Role::Manager, Role::Stylist, Role::Reception] : [Role::Stylist, Role::Reception])
                ->map(fn (Role $r) => ['value' => $r->value, 'label' => $r->label()]),
            'usage' => $user->tenant ? $this->allowance->usage($user->tenant)['staff'] : null,
            'canAdd' => $canAdd->allowed(),
            'limitMessage' => $canAdd->allowed() ? null : $canAdd->message(),
        ]);
    }

    /** New team members get a random password and set their own one via "forgot password" in a real install. */
    public function store(TeamMemberRequest $request): RedirectResponse
    {
        Gate::authorize('create', [User::class, $request->role(), $request->salonId()]);

        $person = new User(['name' => $request->string('name')->trim()->toString(), 'email' => mb_strtolower($request->string('email')->toString()), 'password' => Str::password(32)]);
        $person->role = $request->role();
        $person->salon_id = $request->salonId();
        $person->phone = $request->phone();
        $person->save();

        return back()->with('success', 'Dodano do zespołu: '.$person->name.'.');
    }

    public function update(TeamMemberRequest $request, User $member): RedirectResponse
    {
        Gate::authorize('update', $member);
        /** @var User $user */
        $user = $request->user();
        $role = $request->role();
        $salonId = $request->salonId();
        $active = $request->boolean('is_active', $member->is_active);
        $email = mb_strtolower($request->string('email')->toString());

        if (! $this->policy->mayAssign($user, $role, $salonId)) {
            throw ValidationException::withMessages(['role' => 'Nie możesz nadać tej roli w tym salonie.']);
        }
        $this->guardDemoAccount($member, $email, $role, $salonId, $active);
        $this->guardLastOwner($member, $role, $active);
        if ($member->id === $user->id && ! $active) {
            throw ValidationException::withMessages(['is_active' => 'Nie możesz wyłączyć własnego konta.']);
        }
        if ($active && ! $member->is_active && $user->tenant !== null && ! $this->allowance->canAddStaff($user->tenant)) {
            throw ValidationException::withMessages(['is_active' => $this->policy->limitMessage($user)]);
        }

        $member->fill(['name' => $request->string('name')->trim()->toString(), 'email' => $email, 'phone' => $request->phone()]);
        $member->role = $role;
        $member->salon_id = $salonId;
        $member->is_active = $active;
        $member->save();

        return back()->with('success', 'Zapisano: '.$member->name.($active ? '.' : ' (konto wyłączone).'));
    }

    /** The one-click demo logins must keep working for every visitor: same e-mail, role, salon, and active. */
    private function guardDemoAccount(User $member, string $email, Role $role, ?int $salonId, bool $active): void
    {
        if (! $member->is_demo) {
            return;
        }
        if ($email !== $member->email || $role !== $member->role || $salonId !== $member->salon_id || ! $active) {
            throw ValidationException::withMessages(['email' => 'To konto demo: e-mail, rola, salon i stan konta zostają bez zmian, żeby każdy mógł się nim zalogować. Imię i telefon możesz zmienić.']);
        }
    }

    private function guardLastOwner(User $member, Role $role, bool $active): void
    {
        if ($member->role !== Role::Owner || ($role === Role::Owner && $active)) {
            return;
        }
        $otherOwners = User::query()->where('role', Role::Owner)->where('is_active', true)->whereKeyNot($member->id)->count();
        if ($otherOwners === 0) {
            throw ValidationException::withMessages(['role' => 'W sieci musi zostać co najmniej jedna aktywna właścicielka.']);
        }
    }
}
