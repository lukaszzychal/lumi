<?php

declare(strict_types=1);

namespace App\Features\Team;

use App\Domain\Access\Role;
use App\Http\Controllers\Controller;
use App\Http\Rules\ExistsInTenant;
use App\Models\Salon;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class TeamController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);
        /** @var User $user */
        $user = $request->user();
        $people = $user->role === Role::Owner
            ? User::query()->with('salon:id,name')->orderBy('role')->orderBy('name')->get()
            : User::query()->with('salon:id,name')->where('salon_id', $user->salon_id)->orderBy('role')->orderBy('name')->get();

        $canAdd = Gate::inspect('create', [User::class, Role::Stylist, $user->salon_id ?? Salon::query()->value('id')]);

        return Inertia::render('Team/Index', [
            'people' => $people->map(fn (User $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'email' => $p->email,
                'role' => $p->role?->label(),
                'salon' => $p->salon_id === null ? 'Cała sieć' : $p->salon->name,
            ]),
            'salons' => $user->limitToVisibleSalons(Salon::query(), 'id')->orderBy('name')->get(['id', 'name']),
            'roles' => collect($user->role === Role::Owner ? [Role::Manager, Role::Stylist, Role::Reception] : [Role::Stylist, Role::Reception])
                ->map(fn (Role $r) => ['value' => $r->value, 'label' => $r->label()]),
            'canAdd' => $canAdd->allowed(),
            'limitMessage' => $canAdd->allowed() ? null : $canAdd->message(),
        ]);
    }

    /** New team members get a random password and set their own one via "forgot password" in a real install. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in([Role::Manager->value, Role::Stylist->value, Role::Reception->value])],
            'salon_id' => ['required', 'integer', new ExistsInTenant(Salon::class, 'Wybierz salon.')],
        ], ['email.unique' => 'Ten e-mail ma już konto.', 'name.required' => 'Podaj imię i nazwisko.']);

        Gate::authorize('create', [User::class, Role::from($data['role']), (int) $data['salon_id']]);

        $person = new User(['name' => $data['name'], 'email' => mb_strtolower($data['email']), 'password' => Str::password(32)]);
        $person->role = Role::from($data['role']);
        $person->salon_id = (int) $data['salon_id'];
        $person->save();

        return back()->with('success', 'Dodano do zespołu: '.$person->name.'.');
    }
}
