<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInventoryPermission
{
    public function handle(
        Request $request,
        Closure $next,
        ?string $permission = null
    ): Response {
        $user = $request->user();

        abort_unless(
            $user !== null,
            401
        );

        if (! $permission) {
            $routeName =
                $request->route()?->getName();

            $permission =
                config(
                    'inventory_permissions.routes',
                    []
                )[$routeName] ?? null;
        }

        abort_unless(
            is_string($permission) && $permission !== '',
            403,
            'Inventory permission is not configured.'
        );

        abort_unless(
            $user->hasInventoryPermission($permission),
            403,
            'You do not have permission to perform this action.'
        );

        return $next($request);
    }
}
