<?php

namespace App\Providers;

use App\Services\Ai\GeminiCredentials;
use Carbon\Carbon;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\Cart\CartService::class);
        $this->app->scoped(GeminiCredentials::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('pt_BR');

        FilamentView::registerRenderHook(PanelsRenderHook::HEAD_START, fn () => view('filament.sidebar-state'));

        RateLimiter::for('chatbot', function (Request $request) {
            $key = $request->session()->getId() ?: $request->ip();

            return Limit::perMinute((int) config('services.chatbot.rate_limit_per_minute', 30))->by((tenant('id') ?? 'legacy').':'.$key);
        });

        RateLimiter::for('order-status', function (Request $request) {
            return Limit::perMinute((int) config('services.chatbot.order_status_rate_limit_per_minute', 20))
                ->by((tenant('id') ?? 'legacy').':'.$request->ip());
        });

        RateLimiter::for('storefront-views', function (Request $request) {
            return Limit::perMinute(60)->by((tenant('id') ?? 'legacy').':'.$request->ip());
        });
    }
}
