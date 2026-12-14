<?php

namespace App\Http\Middleware;

use Closure;

class RequireRole
{
    public function handle($request, Closure $next, string ...$roles)
    {
        abort_unless(count(array_intersect($roles, $request->attributes->get('identity')['roles'])) > 0, 403, 'This action requires an assigned business role.');

        return $next($request);
    }
}
