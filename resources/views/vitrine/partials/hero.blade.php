@if ($banners->isNotEmpty())
    <section class="banners wrap" id="top" aria-label="Campanhas da loja">
        <h1 class="sr-only">{{ $company['name'] }}</h1>
        <div class="banners__track" id="banners-track">
            @foreach ($banners as $banner)
                @php($visibleTitle = ($banner->show_title ?? true) ? $banner->title : null)
                <a class="banner" href="{{ $banner->href() }}">
                    <img class="banner__image" src="{{ $banner->imageUrl() }}"
                        alt="{{ $visibleTitle || $banner->subtitle ? '' : ($banner->title ?: 'Campanha '.$loop->iteration.' de '.$company['name']) }}"
                        @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                    @if ($visibleTitle || $banner->subtitle)
                        <div class="banner__caption">
                            @if ($visibleTitle)<strong>{{ $visibleTitle }}</strong>@endif
                            @if ($banner->subtitle)<p>{{ $banner->subtitle }}</p>@endif
                        </div>
                    @endif
                </a>
            @endforeach
        </div>
        @if ($banners->count() > 1 && ! $preview)
            <div class="banners__controls" id="banners-controls" hidden>
                <div class="banners__thumbnails" role="group" aria-label="Escolher campanha">
                    @foreach ($banners as $banner)
                        <button type="button" class="banners__thumbnail" data-banner-index="{{ $loop->index }}"
                            aria-controls="banners-track" aria-label="{{ $banner->title ?: 'Campanha '.$loop->iteration }}"
                            @if ($loop->first) aria-current="true" @endif>
                            <img src="{{ $banner->imageUrl() }}" alt="" loading="lazy" decoding="async">
                        </button>
                    @endforeach
                </div>
                <div class="banners__buttons" role="group" aria-label="Controles do carrossel">
                    <button type="button" class="icon-btn" data-banner-step="-1" aria-controls="banners-track" aria-label="Campanha anterior"><x-storefront-icon name="previous" /></button>
                    <button type="button" class="icon-btn" id="banners-rotation" aria-controls="banners-track" aria-label="Pausar carrossel">
                        <x-storefront-icon name="pause" data-banner-pause />
                        <x-storefront-icon name="play" data-banner-play hidden />
                    </button>
                    <button type="button" class="icon-btn" data-banner-step="1" aria-controls="banners-track" aria-label="Próxima campanha"><x-storefront-icon name="next" /></button>
                </div>
                <span class="sr-only" id="banners-position" aria-live="off">1 / {{ $banners->count() }}</span>
            </div>
        @endif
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
