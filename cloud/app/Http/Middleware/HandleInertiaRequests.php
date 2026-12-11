<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Scheduling\BookingRules;
use App\Http\Navigation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /** @return array<string, mixed>|null */
    private function authProps(Request $request): ?array
    {
        $user = $request->user();
        if (! $user instanceof User || $user->tenant_id === null) {
            return null;
        }
        $user->loadMissing('tenant', 'salon');

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role?->value,
                'roleLabel' => $user->role?->label(),
                'salon' => $user->salon?->name,
            ],
            'tenant' => [
                'name' => $user->tenant?->name,
                'plan' => $user->tenant?->plan->label(),
            ],
            'unreadNotifications' => $user->unreadNotifications()->count(),
        ];
    }

    /**
     * Props every page gets. "calendar" carries the booking rules the server owns, so the front end never
     * guesses today's date (the browser's UTC date is wrong after midnight in Warsaw) or the grid.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => 'Lumi Cloud',
            'demo' => (bool) config('lumi.demo'),
            'auth' => fn () => $this->authProps($request),
            'nav' => fn () => $request->user() instanceof User ? Navigation::for($request->user()) : [],
            'calendar' => fn () => ['today' => CarbonImmutable::today()->format('Y-m-d'), 'gridMinutes' => BookingRules::GRID_MINUTES],
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }
}
