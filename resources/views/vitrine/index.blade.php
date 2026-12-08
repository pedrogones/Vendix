@extends('vitrine.layout')

@section('title', 'Vitrine')

@section('metadata')
    <meta name="description" content="Catálogo da {{ $company['name'] }}. Peça pelo chat com retirada ou entrega." />
@endsection

@section('content')
    @include('vitrine.partials.hero')

    <section class="wrap browse" aria-labelledby="browse-title">
        <div class="browse__head">
            <h2 id="browse-title">Categorias</h2>
            @if ($promotionalProducts->isNotEmpty())
                <a class="storefront-link browse__offers" href="#ofertas">Ver ofertas <x-storefront-icon name="arrow" /></a>
            @endif
        </div>
        <div class="rail-wrap">
            <button type="button" class="rail-nav" id="rail-prev" aria-label="Categorias anteriores" aria-controls="category-chips-container" hidden><x-storefront-icon name="previous" /></button>
            <div class="rail" id="category-chips-container" role="group" aria-label="Filtrar produtos por categoria">
                <button type="button" class="rail-item" data-category-chip="all" aria-pressed="true" aria-controls="products-grid">
                    <span>Todos</span>
                </button>
                @foreach ($categories as $category)
                    @php
                        $categoryPhoto = $category->imageUrl() ?: $categoryPhotos->get($category->id);
                    @endphp
                    <button type="button" class="rail-item" data-category-chip="item" data-category-id="{{ $category->id }}" aria-pressed="false" aria-controls="products-grid">
                        @if ($categoryPhoto)
                            <img class="rail-item__img" src="{{ $categoryPhoto }}" alt="" loading="lazy" decoding="async" width="34" height="34">
                        @endif
                        <span>{{ $category->name }}</span>
                    </button>
                @endforeach
            </div>
            <button type="button" class="rail-nav" id="rail-next" aria-label="Mais categorias" aria-controls="category-chips-container" hidden><x-storefront-icon name="next" /></button>
        </div>
    </section>

    @if ($theme['offers_first'] && $promotionalProducts->isNotEmpty())
        @include('vitrine.partials.offers')
    @endif

    <section class="wrap section storefront-catalog" id="catalogo" aria-labelledby="catalog-title">
        <div class="section__head">
            <div>
                <h2 class="section__title" id="catalog-title" tabindex="-1">Catálogo</h2>
                <p class="search-summary" id="search-summary" role="status" hidden></p>
            </div>
            <div class="catalog-actions">
                <span class="section__hint" id="products-page-indicator"></span>
                <button type="button" class="btn btn--ghost" id="clear-product-search" hidden>Limpar busca</button>
            </div>
        </div>
        <div id="products-grid" class="grid">
            @foreach ($products as $product)
                @include('vitrine.partials.product-card', ['product' => $product, 'filterable' => true])
            @endforeach
        </div>
        <div id="products-empty" class="catalog-empty{{ $products->isNotEmpty() ? ' hidden' : '' }}">
            <x-storefront-icon name="search" />
            <strong>Nenhum produto encontrado</strong>
            <span id="search-empty-hint" hidden>Tente outro nome ou busque pela categoria.</span>
        </div>
        <div id="products-pagination" class="pager">
            <button id="products-prev" type="button" class="page-btn">Anterior</button>
            <div id="products-pages"></div>
            <button id="products-next" type="button" class="page-btn">Próxima</button>
        </div>
    </section>

    @if (! $theme['offers_first'] && $promotionalProducts->isNotEmpty())
        @include('vitrine.partials.offers')
    @endif

    <section class="wrap store-services" aria-label="Como comprar">
        @if ($company['delivery_text'])
            <div><x-storefront-icon name="truck" /><span><strong>Entrega</strong><small>{{ $company['delivery_text'] }}</small></span></div>
        @endif
        @if ($company['pickup_enabled'] && $company['address'])
            <div><x-storefront-icon name="pin" /><span><strong>Retirada na loja</strong><small>{{ $company['address'] }}</small></span></div>
        @endif
        <button type="button" id="path-chat"><x-storefront-icon name="chat" /><span><strong>Pedir no chat</strong><small>Monte seu pedido em uma conversa</small></span><x-storefront-icon name="arrow" /></button>
    </section>
@endsection
