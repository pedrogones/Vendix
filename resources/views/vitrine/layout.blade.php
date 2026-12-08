<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title') | {{ $company['name'] }}</title>
    @yield('metadata')
    <meta name="theme-color" content="{{ $theme['primary'] }}" />
    <link rel="icon" href="{{ $faviconUrl }}" type="image/png" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400..800&display=swap" rel="stylesheet">
    @if ($theme['typeface'] === 'editorial')
        <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,650..800&display=swap" rel="stylesheet">
    @endif
    <link rel="stylesheet" href="{{ asset('css/vitrine.css') }}?v={{ @filemtime(public_path('css/vitrine.css')) }}">
    <style>
        :root {
            --papel: {{ $theme['background'] }};
            --folha: {{ $theme['primary'] }};
            --citrico: {{ $theme['accent'] }};
            --hero: {{ $heroColor }};
            @if ($theme['banner_background'] ?? null)
                --banner-background: {{ $theme['banner_background'] }};
                --banner-foreground: {{ \App\Services\Storefront\ThemeSettings::bannerTextColor($theme['banner_background']) }};
            @endif
        }
        body[data-typeface="editorial"] { --fonte-titulo: Fraunces, Georgia, serif; }
        body[data-typeface="classic"] { --fonte-titulo: Georgia, serif; }
    </style>
</head>
<body class="storefront-home" data-typeface="{{ $theme['typeface'] }}" data-density="{{ $theme['density'] }}">
    @include('vitrine.partials.header')

    <main class="storefront-main">
        @yield('content')
    </main>

    @include('vitrine.partials.footer')
    @include('vitrine.partials.shopping-tools')
    @include('vitrine.partials.tabbar')

    @unless ($preview ?? false)
        @include('vitrine.partials.storefront-js')
        @if ($isCatalog ?? false)
            @include('vitrine.partials.catalog-js')
        @endif
        @stack('scripts')
    @endunless
</body>
</html>
