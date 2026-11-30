@php
    $theme = \App\Services\Storefront\ThemeSettings::DEFAULTS;
    if (function_exists('tenancy') && tenancy()->initialized) {
        $theme = app(\App\Services\Storefront\StorefrontThemeService::class)->published();
    }
    $company = app(\App\Services\StorefrontAgent\StorePublicProfile::class)->toArray();
    $logoUrl = asset_('assets/brand/logo-c.png');
    if (\Illuminate\Support\Facades\Schema::hasTable('store_settings')) {
        $logoUrl = app(\App\Services\Storefront\StoreSettingsService::class)->current()->logoUrl() ?: $logoUrl;
    }
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Entrar') | {{ $company['name'] }}</title>
    <link rel="icon" href="{{ $logoUrl }}" type="image/png" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,600;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="{{ asset('css/vitrine.css') }}?v={{ @filemtime(public_path('css/vitrine.css')) }}">
    <style>
        :root {
            --papel: {{ $theme['background'] }};
            --folha: {{ $theme['primary'] }};
            --citrico: {{ $theme['accent'] }};
        }
    </style>
</head>
<body>
    <div class="topbar">
        <div class="wrap topbar__inner auth-top">
            <a href="{{ url('/') }}" class="topbar__brand">
                <img src="{{ $logoUrl }}" alt="{{ $company['name'] }}" />
                <span>{{ $company['name'] }}</span>
            </a>
            <a href="{{ url('/') }}" class="auth-back"><i class="fa-solid fa-store" aria-hidden="true"></i> Voltar à loja</a>
        </div>
    </div>
    <section class="auth-shell">
        <div class="auth-card">
            @yield('content')
        </div>
    </section>
    @include('vitrine.partials.tabbar')
    @yield('other-scripts')
</body>
</html>
