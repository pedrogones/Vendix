@if ($banners->isNotEmpty())
    <section class="banners wrap" id="top" aria-label="Campanhas da loja">
        <h1 class="sr-only">{{ $company['name'] }}</h1>
        @if ($banners->count() > 1 && ! $preview)
            <div class="banners__controls" id="banners-controls" hidden>
                <button type="button" class="icon-btn" id="banners-rotation" aria-controls="banners-track" aria-label="Pausar carrossel">
                    <x-storefront-icon name="pause" data-banner-pause />
                    <x-storefront-icon name="play" data-banner-play hidden />
                </button>
                <button type="button" class="icon-btn" data-banner-step="-1" aria-controls="banners-track" aria-label="Campanha anterior"><x-storefront-icon name="previous" /></button>
                <span id="banners-position" aria-live="off">1 / {{ $banners->count() }}</span>
                <button type="button" class="icon-btn" data-banner-step="1" aria-controls="banners-track" aria-label="Próxima campanha"><x-storefront-icon name="next" /></button>
            </div>
        @endif
        <div class="banners__track" id="banners-track">
            @foreach ($banners as $banner)
                <a @class(['banner', 'banner--with-copy' => $banner->title || $banner->subtitle]) href="{{ $banner->href() }}">
                    @if ($banner->title || $banner->subtitle)
                        <div class="banner__caption">
                            @if ($banner->title)<strong>{{ $banner->title }}</strong>@endif
                            @if ($banner->subtitle)<p>{{ $banner->subtitle }}</p>@endif
                            <span class="banner__link">Ver campanha <x-storefront-icon name="arrow" /></span>
                        </div>
                    @endif
                    <div class="banner__media">
                        <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title || $banner->subtitle ? '' : 'Campanha '.$loop->iteration.' de '.$company['name'] }}"
                            @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@else
    <header class="hero hero--fallback wrap{{ $featuredProduct ? ' hero--with-product' : '' }}" id="top">
        <div class="hero__content">
            <h1>{{ $theme['headline'] ?: $company['name'] }}</h1>
            @if ($theme['description'])
                <p class="hero__lead">{{ $theme['description'] }}</p>
            @endif
            <div class="hero__actions">
                <a href="#catalogo" class="btn btn--primary">Ver catálogo <x-storefront-icon name="arrow" /></a>
                <button type="button" class="btn btn--ghost" id="hero-chat"><x-storefront-icon name="chat" /> Pedir no chat</button>
            </div>
        </div>
        @if ($featuredProduct)
            <div class="hero__product">
                @include('vitrine.partials.product-card', ['product' => $featuredProduct, 'offerStrip' => true, 'heroFeature' => true])
            </div>
        @endif
    </header>
@endif
