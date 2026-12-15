<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RedirectClientFromFilament
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if ($user) {
            if ($user->roles->isEmpty()) {
                $user->assignRole('Cliente');
            }

            $isCustomer = $user->roles->count() === 1 && $user->hasRole('Cliente');
            if ($isCustomer && $request->is('admin', 'admin/*')) {
                return redirect()->route('portal.account');
            }
        }

        return $next($request);
    }
}
