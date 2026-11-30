@extends('portal.layout')

@section('title', 'Entrar')

@section('content')
    <p class="auth-kicker">Conta da loja</p>
    <h1 class="auth-title">Entrar</h1>
    <p class="auth-lead">Use o e-mail ou o CPF para ver pedidos e cupons desta loja.</p>
    @if ($errors->any())
        <div class="auth-alert" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('portal.login') }}" class="auth-form">
        @csrf
        <label class="field">
            <span>E-mail ou CPF</span>
            <input type="text" id="loginInput" name="login" placeholder="nome@email.com ou 000.000.000-00" required autocomplete="username" />
        </label>
        <label class="field">
            <span>Senha</span>
            <input type="password" name="password" required autocomplete="current-password" />
        </label>
        <button type="submit" class="btn btn--primary auth-submit">Entrar</button>
        <p class="auth-switch">
            Não tem conta?
            <a href="{{ route('portal.register') }}">Criar conta</a>
        </p>
    </form>
@endsection
@section('other-scripts')
    @include('components.js-components.cpfOrEmailMask')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            cpfOrEmailMask(document.getElementById('loginInput'));
        });
    </script>
@endsection
