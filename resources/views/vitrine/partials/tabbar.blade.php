<nav class="tabbar" aria-label="Navegação da loja">
    <a href="{{ url('/') }}" class="{{ request()->routeIs('initial-page') ? 'is-active' : '' }}">Início</a>
    <a href="{{ route('vitrine.coupons') }}" class="{{ request()->routeIs('vitrine.coupons') ? 'is-active' : '' }}">Cupons</a>
    <a href="{{ route('order-status.show') }}">Pedidos</a>
    @auth
        <a href="{{ url('/admin') }}">Conta</a>
    @else
        <a href="{{ route('portal.login') }}">Entrar</a>
    @endauth
</nav>
