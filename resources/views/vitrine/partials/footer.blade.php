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
                    <span class="site-footer__ico"><x-storefront-icon name="phone" /></span>
                    @if ($whatsappUrl)
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener">{{ $company['phone'] }}</a>
                    @else
                        <span>Telefone: {{ $company['phone'] }}</span>
                    @endif
                </li>
            @endif
            @if ($company['address'])
                <li><span class="site-footer__ico"><x-storefront-icon name="pin" /></span><span>{{ $company['address'] }}@if (!empty($company['city'])) · {{ $company['city'] }}@endif</span></li>
            @endif
            @if ($company['hours'])
                <li><span class="site-footer__ico"><x-storefront-icon name="clock" /></span><span>{{ $company['hours'] }}</span></li>
            @endif
            @if ($company['cnpj'])
                <li><span class="site-footer__ico"><x-storefront-icon name="receipt" /></span><span>CNPJ {{ $company['cnpj'] }}</span></li>
            @endif
        </ul>
        <ul class="site-footer__tags">
            @if ($company['instagram'])
                <li><a href="{{ $company['instagram'] }}" target="_blank" rel="noopener">Instagram</a></li>
            @endif
            @if ($company['facebook'])
                <li><a href="{{ $company['facebook'] }}" target="_blank" rel="noopener">Facebook</a></li>
            @endif
            <li><a href="{{ $storefrontUrl }}#catalogo">Catálogo</a></li>
            <li><a href="{{ route('vitrine.coupons') }}">Cupons</a></li>
            <li><a href="{{ route('order-status.show') }}">Pedidos</a></li>
            <li><button type="button" id="footer-chat">Pedir no chat</button></li>
        </ul>
    </div>
    <div class="wrap site-footer__bar">
        <span>Powered by Vendix</span>
    </div>
</footer>
