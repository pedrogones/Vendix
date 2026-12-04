@php
    $hasPromotion = app(\App\Services\Products\ProductPricingService::class)->isPromotion($product);
    $outOfStock = (int) $product->stock <= 0;
    $hasImage = filled($product->image?->url);
    $imageUrl = $hasImage ? $product->image->url : null;
    $discount = null;

    if ($hasPromotion && (float) $product->price > 0) {
        $discount = (int) round(((float) $product->price - (float) $product->promotional_price) / (float) $product->price * 100);
    }

    $filterable = $filterable ?? false;
    $offerStrip = $offerStrip ?? false;
    $heroFeature = $heroFeature ?? false;
    $categoryName = $product->category?->name;
@endphp

<article
    @if($filterable)
        data-product-card="1"
        data-category-id="{{ (int) ($product->category_id ?? 0) }}"
        data-search="{{ $product->name.' '.$categoryName }}"
    @endif
    data-product-id="{{ $product->id }}"
    data-product-name="{{ $product->name }}"
    data-product-price="{{ $hasPromotion ? $product->promotional_price : $product->price }}"
    data-product-original-price="{{ $hasPromotion ? $product->price : '' }}"
    data-product-image="{{ $imageUrl }}"
    data-product-description="{{ $product->description }}"
    data-product-category="{{ $categoryName }}"
    data-product-available="{{ $outOfStock ? 'false' : 'true' }}"
    @class(['offer-card' => $offerStrip, 'product' => ! $offerStrip, 'offer-card--hero' => $heroFeature])
>
    <button type="button" class="product__details" data-product-details aria-haspopup="dialog" aria-label="Ver detalhes de {{ $product->name }}"></button>
    <div class="{{ $offerStrip ? 'offer-card__img' : 'product__img' }}">
        @if ($hasImage)
            <img
                src="{{ $imageUrl }}"
                alt=""
                @if ($heroFeature) fetchpriority="high" @else loading="lazy" @endif
                decoding="async"
            />
        @else
            <span class="img-fallback">Foto indisponível</span>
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
        @if (! $offerStrip && $categoryName)
            <p class="product__cat">{{ $categoryName }}</p>
        @endif

        <{{ $offerStrip ? 'p' : 'h3' }} class="{{ $offerStrip ? 'offer-card__name' : 'product__name' }}">
            {{ $product->name }}
        </{{ $offerStrip ? 'p' : 'h3' }}>

        <div class="product__pricing">
            <div>
                @if ($hasPromotion)
                    <p class="price-old">R$ {{ number_format((float) $product->price, 2, ',', '.') }}</p>
                @endif
                <p class="price-now">R$ {{ number_format((float) ($hasPromotion ? $product->promotional_price : $product->price), 2, ',', '.') }}</p>
            </div>
            @if (! $heroFeature && ! $outOfStock)
                <button type="button" class="product__ask" data-cart-quick-add aria-label="Adicionar {{ $product->name }} à sacola" title="Adicionar à sacola">
                    <x-storefront-icon name="cart-add" />
                </button>
            @endif
        </div>

        @if ($heroFeature)
            <span class="hero__product-link">Ver produto <x-storefront-icon name="arrow" /></span>
        @endif
    </div>
</article>
