<?php

namespace App\Http\Middleware;

use Closure;

class VerifyService
{
    public function handle($request, Closure $next)
    {
        $secret = config('traceflow.service_key');
        abort_unless(is_string($secret) && strlen($secret) >= 32 && hash_equals($secret, (string) $request->header('X-Service-Key')), 403, 'Scoped Quality service credential required.');

        return $next($request);
    }
}
