<?php

namespace App\Providers\Filament;

use App\Filament\Central\Pages\CentralDashboard;
use App\Filament\Central\Pages\Integrations;
use App\Filament\Central\Pages\StoreQueue;
use App\Filament\Central\Resources\CentralAdminResource;
use App\Filament\Central\Resources\PlatformPlanResource;
use App\Filament\Central\Resources\StoreOwnerResource;
use App\Filament\Central\Resources\StoreResource;
use App\Http\Middleware\RequireCentral;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;

class CentralPanelProvider extends PanelProvider
{
    public function register(): void
    {
        if (config('tenancy.enabled')) {
            parent::register();
        }
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('central')
            ->path('central')
            ->domain(config('tenancy.central_host'))
            ->brandName('Motor Central Vendix')
            ->colors(['primary' => Color::hex('#2F5D50')])
            ->authGuard('central')
            ->login()
            ->pages([CentralDashboard::class, Integrations::class, StoreQueue::class])
            ->resources([StoreResource::class, StoreOwnerResource::class, PlatformPlanResource::class, CentralAdminResource::class])
            ->middleware(['web', DisableBladeIconComponents::class, DispatchServingFilamentEvent::class])
            ->middleware([RequireCentral::class], isPersistent: true)
            ->authMiddleware([Authenticate::class, AuthenticateSession::class], isPersistent: true);
    }
}
