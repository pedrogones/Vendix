@extends('portal.layout')

@section('title', 'Consultar pedido')

@section('content')
    <p class="auth-kicker">Pedidos</p>
    <h1 class="auth-title">Consultar pedido</h1>
    <p class="auth-lead">Informe o número do pedido e o telefone usado na compra pelo chat.</p>

    <form method="post" action="{{ route('order-status.lookup') }}" class="auth-form">
        @csrf
        <label class="field">
            Número do pedido
            <input type="text" name="order_number" value="{{ old('order_number', $order_number ?? '') }}" placeholder="000123" required>
        </label>
        <label class="field">
            Telefone com DDD
            <input type="text" name="phone" value="{{ old('phone', $phone ?? '') }}" placeholder="11999998888" required>
        </label>
        <button type="submit" class="btn btn--primary auth-submit">Consultar</button>
        @error('order_number')<div class="auth-alert">{{ $message }}</div>@enderror
        @error('phone')<div class="auth-alert">{{ $message }}</div>@enderror
        @if (! empty($error))
            <div class="auth-alert">{{ $error }}</div>
        @endif
    </form>

    @if ($sale)
        <dl class="account-facts order-facts">
            <div><dt>Pedido</dt><dd>{{ $sale->orderNumber() }}</dd></div>
            <div><dt>Atendimento</dt><dd>{{ \App\Models\Sale::FULFILLMENT_STATUS_LABELS[$sale->fulfillment_status] ?? $sale->fulfillment_status }}</dd></div>
            <div><dt>Modalidade</dt><dd>{{ \App\Models\Sale::FULFILLMENT_TYPE_LABELS[$sale->fulfillment_type] ?? $sale->fulfillment_type }}</dd></div>
            <div><dt>Pagamento</dt><dd>{{ \App\Models\Sale::PAYMENT_STATUS_LABELS[$sale->payment_status] ?? $sale->payment_status }}</dd></div>
            <div><dt>Total</dt><dd>R$ {{ number_format($sale->total, 2, ',', '.') }}</dd></div>
            @if ($sale->fulfillment_type === 'delivery')
                <div><dt>Endereço</dt><dd>{{ \App\Http\Controllers\OrderStatusController::maskAddress($sale->delivery_address) }}</dd></div>
            @endif
        </dl>
        <ul class="order-items">
            @foreach ($sale->items as $item)
                <li>{{ $item->quantity }}× {{ $item->product?->name ?? 'Produto' }} <span>R$ {{ number_format($item->total_price, 2, ',', '.') }}</span></li>
            @endforeach
        </ul>
    @endif
@endsection
