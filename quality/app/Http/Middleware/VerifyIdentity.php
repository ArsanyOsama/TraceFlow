<?php

namespace App\Http\Middleware;

use App\Services\OperationsClient;
use Closure;
use Symfony\Component\HttpKernel\Exception\HttpException;

class VerifyIdentity
{
    public function handle($request, Closure $next)
    {
        $token = $request->bearerToken() ?: ($request->hasSession() ? $request->session()->get('token') : null);
        if (! $token && ! $request->expectsJson()) {
            return redirect('/login');
        }
        abort_unless($token, 401, 'Sign in required.');
        try {
            $identity = app(OperationsClient::class)->call('GET', 'identity/introspect', [], $token);
        } catch (HttpException $error) {
            if ($error->getStatusCode() === 401 && ! $request->expectsJson() && $request->hasSession()) {
                $request->session()->forget('token');
                return redirect('/login')->withErrors(['email' => 'Session expired. Sign in again.']);
            }
            throw $error;
        }
        abort_unless(isset($identity['id'],$identity['roles']), 503, 'Invalid identity claims.');
        abort_if($identity['must_change_password'], 403, 'Replace your temporary password in Operations first.');
        $request->attributes->set('identity', $identity);
        $request->attributes->set('user_token', $token);

        return $next($request);
    }
}
