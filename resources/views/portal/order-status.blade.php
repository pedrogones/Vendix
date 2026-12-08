@extends('vitrine.layout')

@section('title', 'Consultar pedido')

@section('content')
    <section class="wrap storefront-subpage" aria-labelledby="order-lookup-title">
        <header class="subpage-heading">
            <h1 id="order-lookup-title">Consultar pedido</h1>
            <p>Informe o número do pedido e o telefone usado na compra pelo chat.</p>
        </header>

        <div class="order-layout{{ $sale ? ' order-layout--with-result' : '' }}">
            <form method="post" action="{{ route('order-status.lookup') }}" class="order-card auth-form">
                @csrf
                <label class="field">
                    Número do pedido
                    <input type="text" name="order_number" value="{{ old('order_number', $order_number ?? '') }}" placeholder="000123" required>
                </label>
                <label class="field">
                    Telefone com DDD
                    <input type="tel" name="phone" value="{{ old('phone', $phone ?? '') }}" placeholder="11999998888" autocomplete="tel-national" required>
                </label>
                <button type="submit" class="btn btn--primary auth-submit">Consultar</button>
                @error('order_number')<div class="auth-alert" role="alert">{{ $message }}</div>@enderror
                @error('phone')<div class="auth-alert" role="alert">{{ $message }}</div>@enderror
                @if (! empty($error))
                    <div class="auth-alert" role="alert">{{ $error }}</div>
                @endif
            </form>

            @if ($sale)
                <section class="order-card" aria-labelledby="order-details-title">
                    <h2 id="order-details-title">Pedido {{ $sale->orderNumber() }}</h2>
                    <dl class="account-facts order-facts">
                        <div><dt>Atendimento</dt><dd>{{ \App\Models\Sale::FULFILLMENT_STATUS_LABELS[$sale->fulfillment_status] ?? $sale->fulfillment_status }}</dd></div>
                        <div><dt>Modalidade</dt><dd>{{ \App\Models\Sale::FULFILLMENT_TYPE_LABELS[$sale->fulfillment_type] ?? $sale->fulfillment_type }}</dd></div>
                        <div><dt>Pagamento</dt><dd>{{ \App\Models\Sale::PAYMENT_STATUS_LABELS[$sale->payment_status] ?? $sale->payment_status }}</dd></div>
                        <div><dt>Total</dt><dd>R$ {{ number_format($sale->total, 2, ',', '.') }}</dd></div>
                        @if ($sale->fulfillment_type === \App\Models\Sale::FULFILLMENT_DELIVERY)
                            <div><dt>Endereço</dt><dd>{{ \App\Http\Controllers\OrderStatusController::maskAddress($sale->delivery_address) }}</dd></div>
                            @if ($sale->delivery_fee > 0)
                                <div><dt>Frete incluído</dt><dd>R$ {{ number_format($sale->delivery_fee, 2, ',', '.') }}</dd></div>
                            @endif
                        @endif
                    </dl>
                    <ul class="order-items">
                        @foreach ($sale->items as $item)
                            <li>{{ $item->quantity }}× {{ $item->product?->name ?? 'Produto' }} <span>R$ {{ number_format($item->total_price, 2, ',', '.') }}</span></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </section>
@endsection
