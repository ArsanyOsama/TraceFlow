<?php

namespace App\Http\Middleware;

use Closure;

class ContractVersion
{
    public function handle($request, Closure $next)
    {
        return $next($request)->header('X-TraceFlow-Contract', '1');
    }
}
