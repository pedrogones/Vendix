<nav class="tabbar" aria-label="Navegação da loja">
    <a href="{{ $storefrontUrl ?? url('/') }}" @if ($isCatalog ?? request()->routeIs('initial-page')) class="is-active" aria-current="page" @endif>
        <x-storefront-icon name="home" />
        <span>Início</span>
    </a>
    <a href="{{ route('vitrine.coupons') }}" @if (request()->routeIs('vitrine.coupons')) class="is-active" aria-current="page" @endif>
        <x-storefront-icon name="ticket" />
        <span>Cupons</span>
    </a>
    <a href="{{ route('order-status.show') }}" @if (request()->routeIs('order-status.*')) class="is-active" aria-current="page" @endif>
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
