<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Cupons | {{ $company['name'] }}</title>
    <link rel="icon" href="{{ $faviconUrl }}" type="image/png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="{{ asset('css/vitrine.css') }}?v={{ @filemtime(public_path('css/vitrine.css')) }}">
    <style>
        :root {
            --papel: {{ $theme['background'] }};
            --folha: {{ $theme['primary'] }};
            --citrico: {{ $theme['accent'] }};
            --hero: {{ $heroColor }};
        }
    </style>
</head>
<body data-typeface="{{ $theme['typeface'] }}">
    <div class="topbar">
        <div class="wrap topbar__inner">
            <a href="{{ url('/') }}" class="topbar__brand">
                <img src="{{ $logoUrl }}" alt="{{ $company['name'] }}" />
                <span>{{ $company['name'] }}</span>
            </a>
        </div>
    </div>
    <main class="wrap">
        <section class="section">
            <div class="section__head">
                <h1 class="section__title">Cupons da loja</h1>
            </div>
            @forelse ($coupons as $coupon)
                <article class="coupon-card">
                    <strong>{{ $coupon->code }}</strong>
                    <p>{{ $coupon->name }}</p>
                    <p>
                        @if ($coupon->type === \App\Models\Coupon::PERCENT)
                            {{ rtrim(rtrim(number_format((float) $coupon->value, 2, ',', '.'), '0'), ',') }}% de desconto
                        @else
                            R$ {{ number_format((float) $coupon->value, 2, ',', '.') }} de desconto
                        @endif
                        @if ($coupon->min_subtotal)
                            · pedido mínimo R$ {{ number_format((float) $coupon->min_subtotal, 2, ',', '.') }}
                        @endif
                    </p>
                    <p class="coupon-card__hint">Aplique o código na sacola.</p>
                </article>
            @empty
                <div class="empty">Nenhum cupom ativo no momento.</div>
            @endforelse
        </section>
    </main>
    @include('vitrine.partials.tabbar')
</body>
</html>
