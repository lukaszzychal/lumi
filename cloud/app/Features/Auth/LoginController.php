<?php

declare(strict_types=1);

namespace App\Features\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final class LoginController extends Controller
{
    public function show(Request $request): Response
    {
        $demo = (bool) config('lumi.demo');
        /** @var User|null $current */
        $current = $request->user();

        return Inertia::render('Auth/Login', [
            'demoPersonas' => $demo ? DemoPersona::forLoginScreen() : [],
            'demoPassword' => $demo ? config('lumi.demo_password') : null,
            'platformEmail' => $demo ? DemoPersona::PLATFORM_EMAIL : null,
            'signedInAs' => $current?->name,
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $this->endCurrentSession($request);
        if (! Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password'], 'is_active' => true], (bool) ($credentials['remember'] ?? false))) {
            // One message for a wrong e-mail and a wrong password: no account enumeration.
            throw ValidationException::withMessages(['email' => 'Nieprawidłowy e-mail lub hasło.']);
        }

        return $this->enter($request);
    }

    public function demo(Request $request, string $persona): RedirectResponse
    {
        abort_unless(config('lumi.demo'), 404);
        $persona = DemoPersona::tryFrom($persona) ?? abort(404);
        $user = User::query()->where('email', $persona->email())->where('is_demo', true)->firstOrFail();
        $this->endCurrentSession($request);
        Auth::login($user);

        return $this->enter($request);
    }

    public function destroy(Request $request): SymfonyResponse
    {
        $this->endCurrentSession($request);

        // "Wyloguj i otwórz panel" on the login page: the platform panel only signs in a guest.
        // Inertia::location makes the browser load the panel itself (Filament is not an Inertia page).
        return $request->input('dalej') === 'panel' ? Inertia::location('/admin/login') : redirect()->route('login');
    }

    /** Whoever was signed in (a persona, the platform panel) is signed out before the next person signs in. */
    private function endCurrentSession(Request $request): void
    {
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    private function enter(Request $request): RedirectResponse
    {
        $request->session()->regenerate();
        /** @var User $user */
        $user = Auth::user();
        if ($user->is_platform_admin) {
            return redirect('/admin');
        }

        return redirect()->intended($user->role?->takesAppointments() ? '/moj-dzien' : '/');
    }
}
