@php
    $hasPromotion = app(\App\Services\Products\ProductPricingService::class)->isPromotion($product);
    $outOfStock = (int) $product->stock === 0;
    $hasImage = filled($product->image?->url);
    $imageUrl = $hasImage ? $product->image->url : null;
    $initials = \Illuminate\Support\Str::of($product->name)
        ->explode(' ')
        ->filter()
        ->take(2)
        ->map(fn ($part) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))
        ->implode('');
    $discount = null;

    if ($hasPromotion && (float) $product->price > 0) {
        $discount = (int) round(((float) $product->price - (float) $product->promotional_price) / (float) $product->price * 100);
    }

    $filterable = $filterable ?? false;
    $offerStrip = $offerStrip ?? false;
    $heroFeature = $heroFeature ?? false;
@endphp

<button
    type="button"
    @if($filterable)
        data-product-card="1"
        data-category-id="{{ (int) ($product->category_id ?? 0) }}"
        data-search="{{ $product->name.' '.($product->category?->name ?? '') }}"
    @endif
    data-product-id="{{ $product->id }}"
    data-product-name="{{ $product->name }}"
    data-product-price="{{ $hasPromotion ? number_format((float) $product->promotional_price, 2, ',', '.') : number_format((float) $product->price, 2, ',', '.') }}"
    data-product-image="{{ $imageUrl }}"
    @class(['offer-card' => $offerStrip, 'product' => ! $offerStrip, 'offer-card--hero' => $heroFeature])
>
    <div class="{{ $offerStrip ? 'offer-card__img' : 'product__img' }}">
        @if ($hasImage)
            <img
                src="{{ $imageUrl }}"
                alt=""
                @if ($heroFeature) fetchpriority="high" @else loading="lazy" @endif
                decoding="async"
            />
        @else
            <span class="img-fallback" aria-hidden="true">{{ $initials !== '' ? $initials : '?' }}</span>
        @endif

        @if ($hasPromotion && $discount !== null)
            <span class="badge-off">−{{ $discount }}%</span>
        @elseif ($hasPromotion)
            <span class="badge-off">Oferta</span>
        @endif

        @if ($outOfStock)
            <span class="badge-out">Indisponível</span>
        @endif
    </div>

    <div class="{{ $offerStrip ? 'offer-card__body' : 'product__body' }}">
        @if (! $offerStrip && $product->category)
            <p class="product__cat">{{ $product->category->name }}</p>
        @endif

        <{{ $offerStrip ? 'p' : 'h3' }} class="{{ $offerStrip ? 'offer-card__name' : 'product__name' }}">
            {{ $product->name }}
        </{{ $offerStrip ? 'p' : 'h3' }}>

        @if ($hasPromotion)
            <p class="price-old">de R$ {{ number_format((float) $product->price, 2, ',', '.') }}</p>
            <p class="price-now">R$ {{ number_format((float) $product->promotional_price, 2, ',', '.') }}</p>
        @else
            <p class="price-now">R$ {{ number_format((float) $product->price, 2, ',', '.') }}</p>
        @endif

        @if (! $offerStrip && ! $outOfStock)
            <span class="product__ask">Adicionar <x-storefront-icon name="plus" /></span>
        @elseif ($heroFeature)
            <span class="hero__product-link">Ver produto <x-storefront-icon name="arrow" /></span>
        @endif
    </div>
</button>
