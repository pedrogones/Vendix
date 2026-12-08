<header class="topbar">
    <div class="wrap topbar__inner">
        <a href="{{ $storefrontUrl }}" class="topbar__brand" aria-label="{{ $company['name'] }}">
            <img src="{{ $logoUrl }}" alt="" />
            <span>{{ $company['name'] }}</span>
        </a>
        <nav class="topbar__nav" aria-label="Atalhos da loja">
            <a class="topbar__catalog-link" href="{{ $storefrontUrl }}#catalogo">Catálogo</a>
            @if ($hasOffers)
                <a class="topbar__catalog-link" href="{{ $storefrontUrl }}#ofertas">Ofertas</a>
            @endif
            <a href="{{ route('vitrine.coupons') }}" @if (request()->routeIs('vitrine.coupons')) aria-current="page" @endif>Cupons</a>
            <a href="{{ route('order-status.show') }}" @if (request()->routeIs('order-status.*')) aria-current="page" @endif>Pedidos</a>
        </nav>
        <form class="search" id="products-search-form" action="{{ $storefrontUrl }}#catalogo" method="get" role="search">
            <label class="sr-only" for="products-search">Buscar produtos</label>
            <input id="products-search" name="q" type="search" placeholder="Buscar produtos" value="{{ $searchQuery ?? '' }}"
                maxlength="120" autocomplete="off" @if ($isCatalog ?? false) aria-controls="products-grid" @endif />
            <button type="submit" aria-label="Buscar produtos"><x-storefront-icon name="search" /></button>
        </form>
        <div class="topbar__actions">
            <a class="icon-btn topbar__account" href="{{ auth()->check() ? route('portal.account') : route('portal.login') }}" aria-label="{{ auth()->check() ? 'Minha conta' : 'Entrar' }}">
                <x-storefront-icon name="user" />
            </a>
            <button type="button" class="icon-btn icon-btn--cart" id="topbar-cart" aria-label="Abrir sacola" aria-controls="cart-drawer" aria-expanded="false">
                <x-storefront-icon name="bag" />
                <span class="topbar-cart__label">Sacola</span>
                <span class="cart-count" id="cart-count">0</span>
            </button>
        </div>
    </div>
</header>
