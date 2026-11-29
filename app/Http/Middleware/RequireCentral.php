<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireCentral
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            config('tenancy.enabled') && ! tenancy()->initialized && $request->getHost() === config('tenancy.central_host'),
            404,
        );

        return $next($request);
    }
}
