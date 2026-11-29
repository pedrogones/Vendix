<section class="section section--offers" id="ofertas">
    <div class="wrap">
        <div class="offers-panel">
            <div class="section__head">
                <h2 class="section__title section__title-row">
                    <img src="{{ asset_('assets/brand/mark-b.png') }}" alt="" />
                    Ofertas do dia
                </h2>
                <span class="section__hint">Toque para pedir</span>
            </div>

            @if ($promotionalProducts->isEmpty())
                <div class="offers-empty">Nenhuma promoção ativa no momento.</div>
            @else
                <div class="offers">
                    @foreach ($promotionalProducts as $product)
                        @include('vitrine.partials.product-card', [
                            'product' => $product,
                            'offerStrip' => true,
                        ])
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
