<?php

namespace App\Http\Middleware;

use App\Models\Store;
use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Database\Models\Domain;
use Symfony\Component\HttpFoundation\Response;

class ResolveStore
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('tenancy.enabled')) {
            return $next($request);
        }

        $proxies = array_filter(array_map('trim', explode(',', (string) config('tenancy.trusted_proxies'))));
        Request::setTrustedProxies($proxies, Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT);
        $host = $request->getHost();

        if ($host === config('tenancy.central_host')) {
            return $next($request);
        }

        $domain = Domain::query()->with('tenant')->where('domain', $host)->first();
        if ($domain?->tenant?->status !== Store::ACTIVE) {
            $request->attributes->set('store_unavailable', true);
            abort(404);
        }

        try {
            tenancy()->initialize($domain->tenant);

            return $next($request);
        } finally {
            tenancy()->end();
        }
    }
}
