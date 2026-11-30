<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\PlatformPlan;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function index()
    {
        $plans = Schema::hasTable('platform_plans')
            ? PlatformPlan::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get()
            : collect();

        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';
        $pilotHost = 'piloto-roxo.'.config('tenancy.store_domain');

        return view('portal.product', [
            'plans' => $plans,
            'pilotUrl' => $scheme.'://'.$pilotHost.'/',
            'centralLogin' => url('/central/login'),
            'contact' => config('mail.from.address', 'contato@vendix.app'),
        ]);
    }
}
