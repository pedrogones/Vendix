<x-filament-panels::page>
    @php
        $quickActions = [
            'low_stock' => ['Estoque baixo', 'heroicon-o-cube'],
            'chat_queue' => ['Pedidos do chat', 'heroicon-o-inbox'],
            'receipts' => ['Recebimentos', 'heroicon-o-banknotes'],
            'cash_status' => ['Caixa aberto', 'heroicon-o-calculator'],
            'close_cash_help' => ['Fechar caixa', 'heroicon-o-lock-closed'],
        ];
    @endphp

    <x-vendix.assistant-chat name="Assistente do lojista" title="Como posso ajudar sua loja?"
        description="Consulte estoque, pedidos, caixa e recebimentos em uma conversa."
        :messages="$messages" :history="$history" field="question" action="sendQuestion" :limit="500" :enabled="$hasClassifier"
        placeholder="Pergunte sobre sua loja…" waiting-text="Consultando sua loja…"
        unavailable-text="O chat está indisponível. Use uma consulta rápida abaixo.">
        <x-slot:suggestions>
            @foreach ($quickActions as $key => [$label, $icon])
                <button type="button" class="assistant-chat__suggestion" x-bind:disabled="busy"
                    x-on:click="ask(@js($shortcuts[$key]), 'useShortcut', [@js($key)])" title="{{ $shortcuts[$key] }}">
                    <x-dynamic-component :component="$icon" />
                    {{ $label }}
                </button>
            @endforeach
        </x-slot:suggestions>
    </x-vendix.assistant-chat>
</x-filament-panels::page>
