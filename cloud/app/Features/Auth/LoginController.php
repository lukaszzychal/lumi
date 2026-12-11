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

final class LoginController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Auth/Login', [
            'demoPersonas' => config('lumi.demo') ? DemoPersona::forLoginScreen() : [],
            'demoPassword' => config('lumi.demo') ? config('lumi.demo_password') : null,
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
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
        Auth::login($user);

        return $this->enter($request);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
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
