<?php

declare(strict_types=1);

namespace App\Features\Salons;

use App\Features\Billing\PlanAllowance;
use App\Http\Controllers\Controller;
use App\Models\Salon;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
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
            'salons' => Salon::query()->withCount('staff')->orderBy('name')->get()->map(fn (Salon $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'address' => $s->street.', '.$s->city,
                'phone' => $s->phone,
                'staff' => $s->staff_count,
                'hours' => $s->openingHours()->toArray(),
            ]),
            'canCreate' => $create->allowed(),
            'limitMessage' => $create->allowed() ? null : $create->message(),
            'usage' => $user->tenant ? $this->allowance->usage($user->tenant)['salons'] : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Salon::class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('salons', 'name')->where('tenant_id', $request->user()?->tenant_id)],
            'street' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:60'],
            'phone' => ['required', 'string', 'max:20'],
        ], ['name.unique' => 'Salon o tej nazwie już istnieje.']);

        Salon::create($data + ['opening_hours' => [
            1 => ['09:00', '20:00'], 2 => ['09:00', '20:00'], 3 => ['09:00', '20:00'],
            4 => ['09:00', '20:00'], 5 => ['09:00', '20:00'], 6 => ['09:00', '16:00'], 7 => null,
        ]]);

        return back()->with('success', 'Dodano salon '.$data['name'].'.');
    }
}
