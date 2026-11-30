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
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,600;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="{{ asset('css/vitrine.css') }}?v={{ @filemtime(public_path('css/vitrine.css')) }}">
    <style>
        :root {
            --papel: {{ $theme['background'] }};
            --folha: {{ $theme['primary'] }};
            --citrico: {{ $theme['accent'] }};
            --hero: {{ $heroColor }};
        }
        body[data-typeface="editorial"] { --fonte-titulo: Georgia, serif; }
        body[data-typeface="classic"] { --fonte-titulo: Georgia, serif; }
    </style>
</head>
<body data-typeface="{{ $theme['typeface'] }}" data-density="{{ $theme['density'] }}">
    <div class="topbar">
        <div class="wrap topbar__inner">
            <a href="#top" class="topbar__brand">
                <img src="{{ $logoUrl }}" alt="{{ $company['name'] }}" />
                <span>{{ $company['name'] }}</span>
            </a>
            <label class="search">
                <span class="sr-only">Buscar produtos</span>
                <input id="products-search" type="search" placeholder="Buscar no catálogo..." autocomplete="off" />
            </label>
            <div class="topbar__actions">
                <button type="button" class="icon-btn icon-btn--cart" id="topbar-cart" aria-label="Abrir sacola">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M6 7h12l-1 12H7L6 7z" />
                        <path d="M9 7a3 3 0 0 1 6 0" />
                    </svg>
                    <span class="topbar-cart__label">Sacola</span>
                    <span class="cart-count" id="cart-count">0</span>
                </button>
                <button type="button" class="btn btn--primary" id="topbar-chat">Pedir</button>
            </div>
        </div>
    </div>

    @if ($banners->isNotEmpty())
        <div class="banners" id="top">
            @foreach ($banners as $banner)
                <a class="banner" href="{{ $banner->href() }}">
                    <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title ?: $company['name'] }}">
                    @if ($banner->title || $banner->subtitle)
                        <div class="banner__caption">
                            @if ($banner->title)<h1>{{ $banner->title }}</h1>@endif
                            @if ($banner->subtitle)<p>{{ $banner->subtitle }}</p>@endif
                        </div>
                    @endif
                </a>
            @endforeach
        </div>
    @else
        <header class="hero hero--fallback" id="top">
            <div class="wrap hero__content">
                <h1>{{ $theme['headline'] ?: $company['name'] }}</h1>
                @if ($theme['description'])
                    <p class="hero__lead">{{ $theme['description'] }}</p>
                @endif
                <p class="hero__meta">
                    @if ($company['phone'])<span>{{ $company['phone'] }}</span>@endif
                    @if ($company['address'])<span>{{ $company['address'] }}</span>@endif
                    @if ($company['hours'])<span>{{ $company['hours'] }}</span>@endif
                </p>
                <div class="hero__actions">
                    <button type="button" class="btn btn--primary" id="hero-chat">Pedir no chat</button>
                    <a href="#catalogo" class="btn btn--ghost">Ver catálogo</a>
                </div>
            </div>
        </header>
    @endif

    <main class="wrap">
        <section class="section" id="vai-de-que">
            <h2 class="pick__title">Vai de quê hoje?</h2>
            <div class="pick">
                <a class="pick__card" href="#ofertas">
                    <span class="pick__ico" aria-hidden="true"><i class="fa-solid fa-tags"></i></span>
                    <strong>Ofertas</strong>
                    <small>Promoções da casa</small>
                </a>
                <a class="pick__card" href="{{ route('vitrine.coupons') }}">
                    <span class="pick__ico" aria-hidden="true"><i class="fa-solid fa-ticket"></i></span>
                    <strong>Cupons</strong>
                    <small>Desconto na sacola</small>
                </a>
                <a class="pick__card" href="{{ route('order-status.show') }}">
                    <span class="pick__ico" aria-hidden="true"><i class="fa-solid fa-receipt"></i></span>
                    <strong>Pedidos</strong>
                    <small>Consultar pelo telefone</small>
                </a>
                <a class="pick__card" href="#catalogo">
                    <span class="pick__ico" aria-hidden="true"><i class="fa-solid fa-store"></i></span>
                    <strong>Catálogo</strong>
                    <small>Ver tudo da loja</small>
                </a>
            </div>
        </section>

        <section class="section" id="como-pedir">
            <div class="paths">
                <button type="button" class="path path--chat" id="path-chat">
                    <span>Pedir no chat</span>
                    <small>Monte o pedido em conversa</small>
                </button>
                <a href="#catalogo" class="path path--catalog">
                    <span>Ver o catálogo</span>
                    <small>Escolha e coloque na sacola</small>
                </a>
            </div>
            <div class="how">
                <article><strong>1. Escolha</strong><p>Ofertas e catálogo desta loja.</p></article>
                <article><strong>2. Sacola ou chat</strong><p>Adicione produtos ou peça em conversa.</p></article>
                <article><strong>3. Retirada ou entrega</strong>
                    <p>
                        @if ($company['delivery_text']) {{ $company['delivery_text'] }}
                        @elseif ($company['pickup_enabled']) Retirada no local{{ $company['address'] ? ': '.$company['address'] : '' }}.
                        @else Combine a entrega no chat.
                        @endif
                    </p>
                </article>
            </div>
        </section>

        @if ($theme['offers_first'] && $promotionalProducts->isNotEmpty())
            <section class="section" id="ofertas">
                <div class="section__head"><h2 class="section__title">Ofertas</h2></div>
                <div class="strip">
                    @foreach ($promotionalProducts as $product)
                        @include('vitrine.partials.product-card', ['product' => $product, 'offerStrip' => true])
                    @endforeach
                </div>
            </section>
        @endif

        <section class="section" id="catalogo">
            <div class="section__head">
                <h2 class="section__title">Catálogo</h2>
                <span class="section__hint" id="products-page-indicator">Página 1</span>
            </div>
            <div class="rail-wrap">
                <button type="button" class="rail-nav" id="rail-prev" aria-label="Categorias anteriores">‹</button>
                <div class="rail" id="category-chips-container" role="group" aria-label="Categorias">
                    <button type="button" class="rail-item" data-category-chip="all" aria-pressed="true">
                        <span class="rail-item__mark">*</span>Todas
                    </button>
                    @foreach ($categories as $category)
                        <button type="button" class="rail-item" data-category-chip="item" data-category-id="{{ $category->id }}" aria-pressed="false">
                            @if ($category->imageUrl())
                                <img class="rail-item__img" src="{{ $category->imageUrl() }}" alt="">
                            @else
                                <span class="rail-item__mark">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($category->name, 0, 1)) }}</span>
                            @endif
                            {{ $category->name }}
                        </button>
                    @endforeach
                </div>
                <button type="button" class="rail-nav" id="rail-next" aria-label="Mais categorias">›</button>
            </div>
            <div id="products-grid" class="grid">
                @foreach ($products as $product)
                    @include('vitrine.partials.product-card', ['product' => $product, 'filterable' => true])
                @endforeach
            </div>
            <div id="products-empty" class="empty hidden">Nenhum produto encontrado para o filtro atual.</div>
            <div id="products-pagination" class="pager">
                <button id="products-prev" type="button" class="page-btn">Anterior</button>
                <div id="products-pages" style="display:flex;gap:0.4rem"></div>
                <button id="products-next" type="button" class="page-btn">Próxima</button>
            </div>
        </section>

        @unless ($theme['offers_first'])
            @if ($promotionalProducts->isNotEmpty())
                <section class="section" id="ofertas">
                    <div class="section__head"><h2 class="section__title">Ofertas</h2></div>
                    <div class="strip">
                        @foreach ($promotionalProducts as $product)
                            @include('vitrine.partials.product-card', ['product' => $product, 'offerStrip' => true])
                        @endforeach
                    </div>
                </section>
            @endif
        @endunless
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
                        <span class="site-footer__ico" aria-hidden="true">☎</span>
                        @if ($whatsappUrl)
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener">{{ $company['phone'] }}</a>
                        @else
                            <span>Telefone: {{ $company['phone'] }}</span>
                        @endif
                    </li>
                @endif
                @if ($company['address'])
                    <li><span class="site-footer__ico" aria-hidden="true">⌂</span><span>{{ $company['address'] }}@if (!empty($company['city'])) · {{ $company['city'] }}@endif</span></li>
                @endif
                @if ($company['hours'])
                    <li><span class="site-footer__ico" aria-hidden="true">◷</span><span>{{ $company['hours'] }}</span></li>
                @endif
                @if ($company['cnpj'])
                    <li><span class="site-footer__ico" aria-hidden="true">▣</span><span>CNPJ: {{ $company['cnpj'] }}</span></li>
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
                    <button type="button" id="pdp-minus">−</button>
                    <span id="pdp-qty">1</span>
                    <button type="button" id="pdp-plus">+</button>
                </div>
                <button type="button" class="btn btn--primary" id="pdp-add">Adicionar à sacola</button>
                <button type="button" class="btn btn--ghost" id="pdp-close" style="margin-top:.5rem">Fechar</button>
            </div>
        </div>
    </div>

    <button type="button" class="chat-fab" id="chatbot-toggle" aria-label="Abrir chat">💬</button>
    <section class="chat-panel" id="chatbot-panel" aria-live="polite">
        <header class="chat-panel__head">
            <div>
                <p class="chat-panel__eyebrow">Assistente da loja</p>
                <p class="chat-panel__title">{{ $company['name'] }}</p>
            </div>
            <button type="button" class="chat-panel__close" id="chatbot-minimize" aria-label="Fechar">✕</button>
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
