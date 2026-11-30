<x-filament-panels::page>
    @assets
        <link rel="stylesheet" href="{{ asset('css/filament/store-assistant.css') }}">
    @endassets

    <div class="store-assistant">
        <section class="store-assistant__chat" aria-label="Conversa">
            <div class="store-assistant__messages" role="log" aria-live="polite" x-data
                x-on:store-assistant-message.window="$nextTick(() => { $el.scrollTop = $el.scrollHeight })">
                @forelse ($this->messages as $index => $item)
                    <div wire:key="store-assistant-message-{{ $index }}" class="store-assistant__bubble store-assistant__bubble--{{ $item['role'] }}">
                        <span class="sr-only">{{ $item['role'] === 'user' ? 'Você' : 'Assistente' }}</span>
                        <p>{{ $item['text'] }}</p>
                        @if ($item['url'])
                            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endif
                    </div>
                @empty
                    <p class="store-assistant__bubble">Posso ajudar você a consultar estoque, pedidos, caixa e recebimentos ou explicar como usar essas telas.</p>
                @endforelse
                <p wire:loading wire:target="sendQuestion,useShortcut" class="store-assistant__status">Consultando…</p>
            </div>

            <form class="store-assistant__composer" wire:submit="sendQuestion">
                <label class="sr-only" for="store-assistant-question">Sua pergunta</label>
                <textarea id="store-assistant-question" wire:model="question" rows="3" maxlength="500" required
                    wire:loading.attr="disabled" wire:target="sendQuestion,useShortcut"
                    placeholder="Faça uma pergunta sobre sua loja" @disabled(! $hasClassifier)></textarea>
                <div class="store-assistant__composer-footer">
                    @error('question')
                        <p class="store-assistant__error" role="alert">{{ $message }}</p>
                    @enderror
                    @if ($hasClassifier)
                        <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="sendQuestion,useShortcut">Enviar</x-filament::button>
                    @else
                        <p class="store-assistant__status">O chat precisa ser ativado pela plataforma. Use os atalhos abaixo.</p>
                    @endif
                </div>
            </form>
        </section>

        <section class="store-assistant__shortcuts" aria-labelledby="store-assistant-shortcuts">
            <h2 id="store-assistant-shortcuts">Consultas rápidas</h2>
            <div>
                @foreach ($shortcuts as $key => $label)
                    <x-filament::button type="button" size="sm" color="gray" wire:click="useShortcut('{{ $key }}')"
                        wire:loading.attr="disabled" wire:target="sendQuestion,useShortcut">{{ $label }}</x-filament::button>
                @endforeach
            </div>
        </section>
    </div>
</x-filament-panels::page>
