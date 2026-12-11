<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the tenant from the logged-in user. Runs before route model binding (see bootstrap/app.php),
 * so {appointment} of another chain is never found: the visitor gets a 404, not a 403 that confirms it exists.
 */
final class ScopeToTenant
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || $user->tenant_id === null) {
            // Platform admins have no chain; their place is /admin.
            abort(403);
        }
        if (! $user->is_active) {
            // Deactivated while logged in: the open session ends at the next request.
            auth()->guard('web')->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->with('error', 'To konto jest nieaktywne.');
        }
        $this->context->set($user->tenant_id);

        return $next($request);
    }
}
