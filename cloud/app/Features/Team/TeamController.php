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
