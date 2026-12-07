<?php

namespace App\Http\Middleware;

use App\Support\AdminAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next, ?string $section = null): Response
    {
        $routeName = $request->route()?->getName();
        $required = $routeName === null ? $section : AdminAccess::permissionForRoute($routeName);

        if ($required === null) {
            if (in_array($routeName, AdminAccess::OPEN_ROUTES, true)) {
                return $next($request);
            }

            abort(403);
        }

        if ($section !== null && $routeName !== null && $section !== $required) {
            abort(403);
        }

        $admin = Auth::guard('admin')->user();
        if (! $admin || ! $admin->allows($required)) {
            abort(403);
        }

        return $next($request);
    }
}
