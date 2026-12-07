<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces module-level RBAC permissions for authenticated staff accounts.
 */
class EnsureModulePermission
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasPermission($module)) {
            abort(403, 'You do not have permission to access this admin module.');
        }

        return $next($request);
    }
}
