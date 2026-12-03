@php
    $hasPromotion = app(\App\Services\Products\ProductPricingService::class)->isPromotion($product);
    $outOfStock = (int) $product->stock === 0;
    $hasImage = filled($product->image?->url);
    $imageUrl = $hasImage ? $product->image->url : null;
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
        @if (! $offerStrip && $product->category)
            <p class="product__cat">{{ $product->category->name }}</p>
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
                <span class="product__ask"><span class="sr-only">Ver produto</span><x-storefront-icon name="plus" /></span>
            @endif
        </div>

        @if ($heroFeature)
            <span class="hero__product-link">Ver produto <x-storefront-icon name="arrow" /></span>
        @endif
    </div>
</button>
