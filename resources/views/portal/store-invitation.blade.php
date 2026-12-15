@extends('portal.layout')

@section('title', $resetPassword ? 'Redefinir senha' : 'Definir senha')

@section('content')
    <p class="auth-kicker">{{ $resetPassword ? 'Redefinição de senha' : 'Convite Vendix' }}</p>
    <h1 class="auth-title">Acesse {{ config('app.company.name') }}</h1>
    <p class="auth-lead">Defina a senha para entrar no painel desta loja.</p>
    <form method="POST" class="auth-form">
        @csrf
        <label class="field">
            <span>Nova senha</span>
            <input name="password" type="password" required minlength="12" autocomplete="new-password" />
        </label>
        <label class="field">
            <span>Confirme a senha</span>
            <input name="password_confirmation" type="password" required minlength="12" autocomplete="new-password" />
        </label>
        @error('password')
            <div class="auth-alert" role="alert"><p>{{ $message }}</p></div>
        @enderror
        <button class="btn btn--primary auth-submit" type="submit">{{ $resetPassword ? 'Redefinir senha' : 'Definir senha' }}</button>
    </form>
@endsection
