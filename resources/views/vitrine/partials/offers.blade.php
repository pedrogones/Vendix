<section class="wrap section storefront-offers" id="ofertas" aria-labelledby="offers-title">
    <div class="section__head">
        <h2 class="section__title" id="offers-title">Ofertas</h2>
        <a class="storefront-link" href="#catalogo">Ver catálogo <x-storefront-icon name="arrow" /></a>
    </div>
    <div class="strip">
        @foreach ($promotionalProducts as $product)
            @include('vitrine.partials.product-card', ['product' => $product, 'offerStrip' => true])
        @endforeach
    </div>
</section>
