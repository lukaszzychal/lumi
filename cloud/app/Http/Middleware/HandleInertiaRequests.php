<?php

namespace App\Http\Middleware;

use App\Http\Navigation;
use App\Models\User;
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

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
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

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => 'Lumi Cloud',
            'demo' => (bool) config('lumi.demo'),
            'auth' => fn () => $this->authProps($request),
            'nav' => fn () => $request->user() instanceof User ? Navigation::for($request->user()) : [],
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }
}
