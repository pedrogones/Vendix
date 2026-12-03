<nav class="tabbar" aria-label="Navegação da loja">
    <a href="{{ url('/') }}" class="{{ request()->routeIs('initial-page') ? 'is-active' : '' }}">
        <x-storefront-icon name="home" />
        <span>Início</span>
    </a>
    <a href="{{ route('vitrine.coupons') }}" class="{{ request()->routeIs('vitrine.coupons') ? 'is-active' : '' }}">
        <x-storefront-icon name="ticket" />
        <span>Cupons</span>
    </a>
    <a href="{{ route('order-status.show') }}">
        <x-storefront-icon name="bag" />
        <span>Pedidos</span>
    </a>
    @auth
        <a href="{{ route('portal.account') }}" class="{{ request()->routeIs('portal.account') ? 'is-active' : '' }}">
            <x-storefront-icon name="user" />
            <span>Conta</span>
        </a>
    @else
        <a href="{{ route('portal.login') }}">
            <x-storefront-icon name="user" />
            <span>Entrar</span>
        </a>
    @endauth
</nav>
