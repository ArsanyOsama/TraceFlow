<?php

namespace App\Http\Middleware;

use App\Services\IdentityService;
use Closure;

class VerifyIdentity
{
    public function handle($request, Closure $next)
    {
        $token = $request->bearerToken() ?: ($request->hasSession() ? $request->session()->get('token') : null);
        if (! $token && ! $request->expectsJson()) {
            return redirect('/login');
        }
        $identity = app(IdentityService::class)->verify($token);
        $request->attributes->set('identity', $identity);
        if ($identity['must_change_password'] && ! $request->is('api/identity/*', 'api/v1/identity/*', 'workspace/identity/*', 'logout', 'password')) {
            abort(403, 'Replace temporary password first.');
        }

        return $next($request);
    }
}
