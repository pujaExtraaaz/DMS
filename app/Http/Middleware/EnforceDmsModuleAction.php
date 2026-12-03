<?php

namespace App\Http\Middleware;

use App\Support\DmsAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Strict action enforcement on top of broad route groups.
 * Deny by default unless Admin Access or an explicit module action is granted.
 *
 * Usage: middleware('dms.module:orders') or middleware('dms.module') to auto-detect.
 */
class EnforceDmsModuleAction
{
    public function handle(Request $request, Closure $next, ?string $module = null): Response
    {
        $user = $request->user();
        // Guests: leave to auth middleware. Unauthenticated public routes stay open.
        if (! $user) {
            return $next($request);
        }

        if (DmsAccess::hasAdminAccess($user)) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        $module = ($module && $module !== '') ? $module : DmsAccess::resolveModule($routeName);

        // Unmapped routes keep existing route middleware only (deny is not silent-grant).
        if (! $module) {
            return $next($request);
        }

        $action = DmsAccess::resolveAction($routeName, $request->method());
        $abilities = DmsAccess::abilitiesFor($module, $action);

        if (! DmsAccess::allows($abilities, $user)) {
            abort(403, "Missing permission for {$module}.{$action}.");
        }

        return $next($request);
    }
}
