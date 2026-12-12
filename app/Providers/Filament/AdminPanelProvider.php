<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Auth\Register;
use App\Filament\Pages\ControlPanel;
use App\Http\Middleware\RedirectClientFromFilament;
use App\Http\Middleware\RequireStore;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Joaopaulolndev\FilamentEditProfile\FilamentEditProfilePlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->authGuard('web')
            ->login(Login::class)
            ->registration(Register::class)
            ->brandLogo(fn (): string => asset_('assets/brand/logo-a.png'))
            ->darkModeBrandLogo(fn (): string => asset_('assets/brand/logo-a.png'))
            ->brandLogoHeight('2rem')
            ->favicon(fn (): string => asset_('assets/brand/logo-c.png'))
            ->colors([
                'primary' => Color::hex('#2F5D50'),
                'warning' => Color::hex('#D4A017'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                ControlPanel::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->middleware([RequireStore::class], isPersistent: true)
            ->sidebarCollapsibleOnDesktop()
            ->authMiddleware([
                Authenticate::class,
                RedirectClientFromFilament::class,
            ], isPersistent: true)->assets([
                Css::make('css-painel', asset_('css/filament/painel.css')),
                Css::make('css-pdv', asset_('css/filament/pdv.css').'?v='.filemtime(public_path('css/filament/pdv.css'))),
                Js::make(
                    'html5-qrcode-lib',
                    'https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js'
                ),

                Js::make(
                    'qr-scanner',
                    asset_('js/filament/qr-scanner.js').'?v='.filemtime(public_path('js/filament/qr-scanner.js'))
                ),
            ])
            ->plugins([FilamentEditProfilePlugin::make()
                ->canAccess(fn () => auth()->user()?->can('edit-my-profile') ?? false)
                ->shouldShowAvatarForm()
                ->setIcon('heroicon-o-user')
                ->shouldShowDeleteAccountForm(false), ]);
    }
}
