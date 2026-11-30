@extends('portal.layout')

@section('title', 'Criar conta')

@section('content')
    <p class="auth-kicker">Conta da loja</p>
    <h1 class="auth-title">Criar conta</h1>
    <p class="auth-lead">Cadastro só nesta loja. Sem taxa e sem cartão.</p>
    @if ($errors->any())
        <div class="auth-alert" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif
    <form method="POST" action="{{ route('register.store') }}" class="auth-form" autocomplete="off">
        @csrf
        <label class="field">
            <span>Nome</span>
            <input type="text" name="name" required placeholder="Como quer ser chamado" />
        </label>
        <label class="field">
            <span>CPF</span>
            <input type="text" name="cpf" id="cpf" required placeholder="000.000.000-00" inputmode="numeric" />
        </label>
        <label class="field">
            <span>Telefone</span>
            <input type="tel" name="phone" id="phone" placeholder="(00) 00000-0000" />
        </label>
        <label class="field">
            <span>E-mail</span>
            <input type="email" name="email" required autocomplete="new-email" placeholder="nome@email.com" />
        </label>
        <label class="field">
            <span>Senha</span>
            <input type="password" name="password" required autocomplete="new-password" minlength="6" placeholder="Mínimo 6 caracteres" />
        </label>
        <button type="submit" class="btn btn--primary auth-submit">Cadastrar</button>
        <p class="auth-switch">
            Já tem conta?
            <a href="{{ route('portal.login') }}">Entrar</a>
        </p>
    </form>
@endsection
@section('other-scripts')
    @include('components.js-components.cpfOrEmailMask')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            cpfOrEmailMask(document.getElementById('cpf'));
            phoneMask(document.getElementById('phone'));
        });
    </script>
@endsection
