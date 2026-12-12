<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Gemini</x-slot>
        <x-slot name="description">
            A chave salva aqui vale para todas as lojas. Ela atende à IA da vitrine, ao chatbot, ao Assistente do lojista e à busca de produtos pelo código de barras.
        </x-slot>

        @if ($storageReady)
            <x-filament::badge color="gray">{{ $keyStatus }}</x-filament::badge>

            <form wire:submit="save" class="mt-5 space-y-4">
                {{ $this->form }}

                <x-filament::button type="submit">
                    Salvar chave
                </x-filament::button>
            </form>
        @else
            <p>Atualize o banco da Central com <code>php artisan vendix:central-migrate --force</code> para configurar a chave pelo painel.</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
