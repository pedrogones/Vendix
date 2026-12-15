@php($heading = $resetPassword ? 'Redefinir senha' : 'Definir senha')

<x-filament-panels::layout.simple :has-topbar="false">
    <div class="fi-simple-page-content">
        <x-filament-panels::header.simple :heading="$heading">
            <x-slot name="subheading">Painel da loja {{ $storeName }}</x-slot>
        </x-filament-panels::header.simple>

        <form method="POST" class="fi-sc-form">
            @csrf

            <x-filament-forms::field-wrapper id="password" label="Nova senha" state-path="password" required>
                <x-filament::input.wrapper :valid="! $errors->has('password')">
                    <x-filament::input id="password" name="password" type="password" required minlength="12" autocomplete="new-password" />
                </x-filament::input.wrapper>
            </x-filament-forms::field-wrapper>

            <x-filament-forms::field-wrapper id="password_confirmation" label="Confirme a senha" required>
                <x-filament::input.wrapper>
                    <x-filament::input id="password_confirmation" name="password_confirmation" type="password" required minlength="12" autocomplete="new-password" />
                </x-filament::input.wrapper>
            </x-filament-forms::field-wrapper>

            <x-filament::button type="submit">{{ $heading }}</x-filament::button>
        </form>
    </div>
</x-filament-panels::layout.simple>
