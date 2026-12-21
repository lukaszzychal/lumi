<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ScopeToTenant;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global, not in the web group: redirects, 404 pages and /up must carry the headers too.
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [HandleInertiaRequests::class]);
        $middleware->alias(['tenant' => ScopeToTenant::class]);
        // The tenant must be known before {model} parameters are resolved, otherwise the scope hides everything.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: ScopeToTenant::class);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->validateCsrfTokens(except: ['stripe/webhook']);
        $middleware->trustProxies(at: ['127.0.0.1', '172.16.0.0/12', '10.0.0.0/8']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Friendly error screens in the app's own look; never a stack trace (APP_DEBUG=false on the server).
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();
            // A salon account opening the platform panel: back to the login page, which can switch accounts.
            if ($status === 403 && $request->is('admin*') && $request->user()?->tenant_id !== null) {
                return redirect()->route('login')->with('error', 'Panel platformy jest dla konta platformy. Wybierz je poniżej albo wróć do swojego konta.');
            }
            if (($status >= 500 && app()->hasDebugModeEnabled()) || $request->is('admin*', 'livewire*', 'stripe/*', 'up') || ($request->expectsJson() && ! $request->header('X-Inertia'))) {
                return $response;
            }
            if ($status === 419) {
                return back()->with('error', 'Sesja wygasła. Spróbuj jeszcze raz.');
            }
            if (in_array($status, [403, 404, 429, 500, 503], true)) {
                return Inertia::render('Error', ['status' => $status])->toResponse($request)->setStatusCode($status);
            }

            return $response;
        });
    })->create();
