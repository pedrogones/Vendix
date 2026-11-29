<?php

namespace App\Http\Middleware;

use App\Models\Store;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireStore
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('tenancy.enabled') && ! tenancy()->initialized) {
            $slug = config('tenancy.legacy_redirect_slug');
            if ($slug && $request->isMethod('GET') && $request->routeIs('vitrine.preview', 'order-status.show', 'order-status.token')) {
                $legacy = Store::query()->where('slug', $slug)->where('adopted', true)->where('status', Store::ACTIVE)->first();
                if ($legacy) {
                    return redirect()->away($legacy->publicUrl($request->getRequestUri()));
                }
            }

            abort(404);
        }

        return $next($request);
    }
}
