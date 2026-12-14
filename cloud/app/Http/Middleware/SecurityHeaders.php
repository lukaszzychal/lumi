<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers for the tenant app. The CSP uses a nonce for Vite's script tags, so no inline script runs
 * without it. Filament (/admin) ships inline Alpine expressions, so it gets a looser policy of its own.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $isAdmin = $request->is('admin', 'admin/*', 'livewire*', 'filament/*');
        $dev = app()->environment('local') && file_exists(public_path('hot'));
        $viteDev = $dev ? ' http://localhost:5174 ws://localhost:5174' : '';

        $csp = $isAdmin
            ? "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'"
            : "default-src 'self'; script-src 'self' 'nonce-{$nonce}'{$viteDev}; style-src 'self' 'unsafe-inline'{$viteDev}; img-src 'self' data:; font-src 'self'{$viteDev}; connect-src 'self'{$viteDev}; frame-ancestors 'none'; base-uri 'self'; form-action 'self' https://checkout.stripe.com https://billing.stripe.com; object-src 'none'";

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        // Demo: no search engine should index chains, clients or the login page.
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
