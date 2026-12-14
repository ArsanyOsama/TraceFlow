<?php

namespace App\Http\Middleware;

use App\Services\OperationsClient;
use Closure;

class VerifyIdentity
{
    public function handle($request, Closure $next)
    {
        $token = $request->bearerToken() ?: ($request->hasSession() ? $request->session()->get('token') : null);
        abort_unless($token, 401, 'Sign in required.');
        if (! $token && ! $request->expectsJson()) {
            return redirect('/login');
        }
        $identity = app(OperationsClient::class)->call('GET', 'identity/introspect', [], $token);
        abort_unless(isset($identity['id'],$identity['roles']), 503, 'Invalid identity claims.');
        abort_if($identity['must_change_password'], 403, 'Replace your temporary password in Operations first.');
        $request->attributes->set('identity', $identity);
        $request->attributes->set('user_token', $token);

        return $next($request);
    }
}
