@extends('portal.layout')

@section('title', 'Conta')

@section('content')
    <p class="auth-kicker">Sua conta</p>
    <h1 class="auth-title">Olá, {{ $user->name }}</h1>
    <p class="auth-lead">Esta é a conta de cliente desta loja. O painel de gestão é só da equipe.</p>

    <dl class="account-facts">
        <div><dt>E-mail</dt><dd>{{ $user->email }}</dd></div>
        @if ($cpf)
            <div><dt>CPF</dt><dd>{{ $cpf }}</dd></div>
        @endif
        @if ($phone)
            <div><dt>Telefone</dt><dd>{{ $phone }}</dd></div>
        @endif
    </dl>

    <a class="btn btn--ghost auth-submit" href="{{ route('order-status.show') }}">Meus pedidos</a>

    <form method="POST" action="{{ route('portal.logout') }}" class="auth-form" style="margin-top:.85rem">
        @csrf
        <button type="submit" class="btn btn--primary auth-submit">Sair</button>
    </form>
@endsection
