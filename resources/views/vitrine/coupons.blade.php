@extends('vitrine.layout')

@section('title', 'Cupons')

@section('content')
    <section class="wrap storefront-subpage" aria-labelledby="coupons-title">
        <header class="subpage-heading">
            <h1 id="coupons-title">Cupons da loja</h1>
            <p>Copie o código e aplique na sacola antes de finalizar o pedido.</p>
        </header>

        @if ($coupons->isNotEmpty())
            <div class="coupon-list">
                @foreach ($coupons as $coupon)
                    <article class="coupon-card">
                        <div class="coupon-card__body">
                            <span class="coupon-card__icon" aria-hidden="true"><x-storefront-icon name="ticket" /></span>
                            <div class="coupon-card__discount">
                                @if ($coupon->type === \App\Models\Coupon::PERCENT)
                                    {{ rtrim(rtrim(number_format((float) $coupon->value, 2, ',', '.'), '0'), ',') }}%
                                @else
                                    R$ {{ number_format((float) $coupon->value, 2, ',', '.') }}
                                @endif
                                <small>de desconto</small>
                            </div>
                            <h2>{{ $coupon->name }}</h2>
                            @if ($coupon->min_subtotal > 0 || $coupon->ends_at)
                                <ul class="coupon-card__terms">
                                    @if ($coupon->min_subtotal > 0)
                                        <li>Em compras a partir de R$ {{ number_format((float) $coupon->min_subtotal, 2, ',', '.') }}</li>
                                    @endif
                                    @if ($coupon->ends_at)
                                        <li>Válido até {{ $coupon->ends_at->copy()->timezone(config('app.business_timezone'))->format('d/m/Y H:i') }}</li>
                                    @endif
                                </ul>
                            @endif
                        </div>
                        <div class="coupon-card__code">
                            <code>{{ $coupon->code }}</code>
                            <button type="button" class="btn btn--ghost" data-copy-coupon aria-label="Copiar código {{ $coupon->code }}">Copiar código</button>
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="sr-only" id="coupon-copy-status" role="status"></p>
        @else
            <div class="catalog-empty">
                <x-storefront-icon name="ticket" />
                <strong>Nenhum cupom ativo no momento</strong>
                <a class="btn btn--ghost" href="{{ $storefrontUrl }}#catalogo">Ver produtos</a>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        const couponStatus = document.getElementById('coupon-copy-status');

        document.querySelectorAll('[data-copy-coupon]').forEach(function (button) {
            let resetLabel;
            button.addEventListener('click', async function () {
                const code = button.previousElementSibling;
                const value = code.textContent.trim();
                window.clearTimeout(resetLabel);

                try {
                    await navigator.clipboard.writeText(value);
                    button.textContent = 'Copiado!';
                    couponStatus.textContent = 'Código ' + value + ' copiado.';
                } catch {
                    const selection = window.getSelection();
                    const range = document.createRange();
                    range.selectNodeContents(code);
                    selection.removeAllRanges();
                    selection.addRange(range);
                    button.textContent = 'Código selecionado';
                    couponStatus.textContent = 'Código selecionado. Copie usando seu dispositivo.';
                }
                resetLabel = window.setTimeout(() => { button.textContent = 'Copiar código'; }, 2000);
            });
        });
    </script>
@endpush
