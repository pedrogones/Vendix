<nav class="tabbar" aria-label="Navegação da loja">
    <a href="{{ url('/') }}" class="{{ request()->routeIs('initial-page') ? 'is-active' : '' }}">
        <i class="fa-solid fa-house" aria-hidden="true"></i>
        <span>Início</span>
    </a>
    <a href="{{ route('vitrine.coupons') }}" class="{{ request()->routeIs('vitrine.coupons') ? 'is-active' : '' }}">
        <i class="fa-solid fa-ticket" aria-hidden="true"></i>
        <span>Cupons</span>
    </a>
    <a href="{{ route('order-status.show') }}">
        <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
        <span>Pedidos</span>
    </a>
    @auth
        @php
            $contaHref = auth()->user()->can('view-dashboard')
                ? url('/admin')
                : route('portal.account');
        @endphp
        <a href="{{ $contaHref }}" class="{{ request()->routeIs('portal.account') ? 'is-active' : '' }}">
            <i class="fa-solid fa-user" aria-hidden="true"></i>
            <span>Conta</span>
        </a>
    @else
        <a href="{{ route('portal.login') }}">
            <i class="fa-solid fa-user" aria-hidden="true"></i>
            <span>Entrar</span>
        </a>
    @endauth
</nav>
