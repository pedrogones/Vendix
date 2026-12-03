<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>{{ $company['name'] }} | Vitrine</title>
    <meta name="description" content="Catálogo da {{ $company['name'] }}. Peça pelo chat — retirada ou entrega." />
    <meta name="theme-color" content="{{ $theme['primary'] }}" />
    <link rel="icon" href="{{ $faviconUrl }}" type="image/png" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400..800&family=Fraunces:opsz,wght@9..144,650..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/vitrine.css') }}?v={{ @filemtime(public_path('css/vitrine.css')) }}">
    <style>
        :root {
            --papel: {{ $theme['background'] }};
            --folha: {{ $theme['primary'] }};
            --citrico: {{ $theme['accent'] }};
            --hero: {{ $heroColor }};
        }
        body[data-typeface="editorial"] { --fonte-titulo: Fraunces, Georgia, serif; }
        body[data-typeface="classic"] { --fonte-titulo: Georgia, serif; }
    </style>
</head>
<body class="storefront-home" data-typeface="{{ $theme['typeface'] }}" data-density="{{ $theme['density'] }}">
    <header class="topbar">
        <div class="wrap topbar__inner">
            <a href="#top" class="topbar__brand" aria-label="{{ $company['name'] }}">
                <img src="{{ $logoUrl }}" alt="" />
                <span>{{ $company['name'] }}</span>
            </a>
            <label class="search">
                <span class="sr-only">Buscar produtos</span>
                <x-storefront-icon name="search" />
                <input id="products-search" type="search" placeholder="Buscar produtos" autocomplete="off" aria-controls="products-grid" />
            </label>
            <div class="topbar__actions">
                <a class="icon-btn topbar__account" href="{{ auth()->check() ? route('portal.account') : route('portal.login') }}" aria-label="{{ auth()->check() ? 'Minha conta' : 'Entrar' }}">
                    <x-storefront-icon name="user" />
                </a>
                <button type="button" class="icon-btn icon-btn--cart" id="topbar-cart" aria-label="Abrir sacola">
                    <x-storefront-icon name="bag" />
                    <span class="topbar-cart__label">Sacola</span>
                    <span class="cart-count" id="cart-count">0</span>
                </button>
            </div>
        </div>
    </header>

    <main>
        @include('vitrine.partials.hero')

        <section class="wrap browse" aria-labelledby="browse-title">
            <div class="browse__head">
                <h2 id="browse-title">Vai de quê hoje?</h2>
                <div class="browse__links">
                    @if ($promotionalProducts->isNotEmpty())
                        <a href="#ofertas"><x-storefront-icon name="tag" /> Ofertas</a>
                    @endif
                    <a href="{{ route('vitrine.coupons') }}"><x-storefront-icon name="ticket" /> Cupons</a>
                    <a href="{{ route('order-status.show') }}"><x-storefront-icon name="receipt" /> Pedidos</a>
                </div>
            </div>
            <div class="rail-wrap">
                <button type="button" class="rail-nav" id="rail-prev" aria-label="Categorias anteriores" aria-controls="category-chips-container" hidden><x-storefront-icon name="previous" /></button>
                <div class="rail" id="category-chips-container" role="group" aria-label="Filtrar produtos por categoria">
                    <button type="button" class="rail-item" data-category-chip="all" aria-pressed="true" aria-controls="products-grid">
                        <span class="rail-item__mark"><x-storefront-icon name="grid" /></span>
                        <span>Todos os produtos</span>
                    </button>
                    @foreach ($categories as $category)
                        @php
                            $categoryPhoto = $category->imageUrl() ?: $categoryPhotos->get($category->id);
                        @endphp
                        <button type="button" class="rail-item" data-category-chip="item" data-category-id="{{ $category->id }}" aria-pressed="false" aria-controls="products-grid">
                            <span class="rail-item__mark">
                                @if ($categoryPhoto)
                                    <img class="rail-item__img" src="{{ $categoryPhoto }}" alt="" loading="lazy" decoding="async">
                                @else
                                    <x-storefront-icon name="box" />
                                @endif
                            </span>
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
                <h2 class="section__title" id="catalog-title" tabindex="-1">Catálogo</h2>
                <span class="section__hint" id="products-page-indicator" aria-live="polite"></span>
            </div>
            <div id="products-grid" class="grid">
                @foreach ($products as $product)
                    @include('vitrine.partials.product-card', ['product' => $product, 'filterable' => true])
                @endforeach
            </div>
            <div id="products-empty" class="empty{{ $products->isNotEmpty() ? ' hidden' : '' }}">Nenhum produto encontrado.</div>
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
    </main>

    @php
        $phoneDigits = preg_replace('/\D+/', '', (string) ($company['phone'] ?? ''));
        $whatsappUrl = null;
        if ($phoneDigits !== '') {
            $whatsappUrl = 'https://wa.me/'.(str_starts_with($phoneDigits, '55') ? $phoneDigits : '55'.$phoneDigits);
        }
    @endphp
    <footer class="site-footer">
        <div class="wrap site-footer__grid">
            <div class="site-footer__brand">
                <img src="{{ $logoUrl }}" alt="">
                <strong>{{ $company['name'] }}</strong>
                @if ($company['legal_notice'])
                    <p class="site-footer__legal">{{ $company['legal_notice'] }}</p>
                @endif
            </div>
            <ul class="site-footer__facts">
                @if ($company['phone'])
                    <li>
                        <span class="site-footer__ico"><x-storefront-icon name="phone" /></span>
                        @if ($whatsappUrl)
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener">{{ $company['phone'] }}</a>
                        @else
                            <span>Telefone: {{ $company['phone'] }}</span>
                        @endif
                    </li>
                @endif
                @if ($company['address'])
                    <li><span class="site-footer__ico"><x-storefront-icon name="pin" /></span><span>{{ $company['address'] }}@if (!empty($company['city'])) · {{ $company['city'] }}@endif</span></li>
                @endif
                @if ($company['hours'])
                    <li><span class="site-footer__ico"><x-storefront-icon name="clock" /></span><span>{{ $company['hours'] }}</span></li>
                @endif
                @if ($company['cnpj'])
                    <li><span class="site-footer__ico"><x-storefront-icon name="receipt" /></span><span>CNPJ {{ $company['cnpj'] }}</span></li>
                @endif
            </ul>
            <ul class="site-footer__tags">
                @if ($company['instagram'])
                    <li><a href="{{ $company['instagram'] }}" target="_blank" rel="noopener">Instagram</a></li>
                @endif
                @if ($company['facebook'])
                    <li><a href="{{ $company['facebook'] }}" target="_blank" rel="noopener">Facebook</a></li>
                @endif
                <li><a href="#catalogo">Catálogo</a></li>
                <li><a href="#top" id="footer-chat">Pedir no chat</a></li>
            </ul>
        </div>
        <div class="wrap site-footer__bar">
            <span>Powered by Vendix</span>
        </div>
    </footer>

    <aside class="cart-drawer" id="cart-drawer">
        <header class="cart-drawer__head">
            <strong>Sacola</strong>
            <button type="button" id="cart-close" class="icon-btn">Fechar</button>
        </header>
        <div class="cart-drawer__body" id="cart-items">Sacola vazia.</div>
        <div class="cart-foot">
            <form id="cart-coupon-form" class="cart-coupon">
                <label class="sr-only" for="cart-coupon-code">Cupom</label>
                <input id="cart-coupon-code" name="code" type="text" maxlength="40" placeholder="Cupom" autocomplete="off" />
                <button type="submit">Aplicar</button>
            </form>
            <p id="cart-coupon-msg" class="cart-coupon__msg"></p>
            <p id="cart-subtotal"></p>
            <button type="button" class="btn btn--primary" id="cart-checkout" style="width:100%">Fechar pedido no chat</button>
        </div>
    </aside>

    <div class="pdp" id="pdp" hidden>
        <div class="pdp__card">
            <div class="pdp__img" id="pdp-img"></div>
            <div class="pdp__body">
                <h2 id="pdp-name"></h2>
                <p class="price-now" id="pdp-price"></p>
                <div class="qty">
                    <button type="button" id="pdp-minus" aria-label="Reduzir quantidade"><x-storefront-icon name="minus" /></button>
                    <span id="pdp-qty">1</span>
                    <button type="button" id="pdp-plus" aria-label="Aumentar quantidade"><x-storefront-icon name="plus" /></button>
                </div>
                <button type="button" class="btn btn--primary" id="pdp-add">Adicionar à sacola</button>
                <button type="button" class="btn btn--ghost" id="pdp-close" style="margin-top:.5rem">Fechar</button>
            </div>
        </div>
    </div>

    <button type="button" class="chat-fab" id="chatbot-toggle" aria-label="Abrir chat" aria-controls="chatbot-panel" aria-expanded="false"><x-storefront-icon name="chat" /></button>
    <section class="chat-panel" id="chatbot-panel" aria-live="polite">
        <header class="chat-panel__head">
            <div>
                <p class="chat-panel__eyebrow">Assistente da loja</p>
                <p class="chat-panel__title">{{ $company['name'] }}</p>
            </div>
            <button type="button" class="chat-panel__close" id="chatbot-minimize" aria-label="Fechar chat"><x-storefront-icon name="close" /></button>
        </header>
        <div id="chatbot-messages" class="chat-panel__msgs">
            <div class="chatbot-bubble chatbot-bubble--bot">Olá! Diga o que precisa — posso montar o pedido e combinar retirada ou entrega.</div>
        </div>
        <div id="chatbot-loader" class="chat-loader">Consultando resposta...</div>
        <form id="chatbot-form" class="chat-panel__form">
            <label for="chatbot-input" class="sr-only">Mensagem</label>
            <input id="chatbot-input" type="text" maxlength="500" placeholder="Ex.: quero 2 arroz" />
            <button type="submit">Enviar</button>
        </form>
    </section>

    @include('vitrine.partials.tabbar')

    @unless ($preview)
        @include('vitrine.partials.storefront-js')
    @endunless
</body>
</html>
