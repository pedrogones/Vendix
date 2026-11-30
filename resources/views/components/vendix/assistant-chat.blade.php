@props([
    'name', 'title', 'description', 'messages', 'history', 'field', 'action', 'limit', 'placeholder', 'enabled',
    'waitingText', 'unavailableText', 'studio' => false,
])

@assets
    <link rel="stylesheet" href="{{ asset('css/filament/assistant-chat.css') }}?v={{ filemtime(public_path('css/filament/assistant-chat.css')) }}">
@endassets

<section {{ $attributes->class(['assistant-chat', 'assistant-chat--studio' => $studio]) }} aria-labelledby="{{ $field }}-chat-title"
    data-empty="{{ $messages === [] ? 'true' : 'false' }}" x-bind:class="{ 'assistant-chat--busy': busy }" x-init="scrollToLatest()"
    x-data="{
        draft: $wire.entangle(@js($field)),
        pending: '',
        busy: false,
        scrollToLatest() {
            this.$nextTick(() => { this.$refs.transcript.scrollTop = this.$refs.transcript.scrollHeight });
        },
        async ask(message = this.draft, method = @js($action), params = []) {
            const question = message.trim();
            if (!question || this.busy) return;
            this.pending = question;
            this.busy = true;
            this.scrollToLatest();
            try {
                await this.$wire.$call(method, ...params);
            } finally {
                this.pending = '';
                this.busy = false;
                this.scrollToLatest();
            }
        },
        suggest(message) {
            this.draft = message;
            this.$nextTick(() => this.$refs.input.focus());
        },
    }">
    <header class="assistant-chat__header">
        <span class="assistant-chat__mark" aria-hidden="true"><x-heroicon-s-sparkles /></span>
        @if ($studio)
            <h2 id="{{ $field }}-chat-title">{{ $name }}</h2>
        @else
            <h1 id="{{ $field }}-chat-title">{{ $name }}</h1>
        @endif
        @if ($enabled)
            <span class="assistant-chat__model">Gemini</span>
        @endif
    </header>

    @if ($history->hasPages())
        <nav class="assistant-chat__history" aria-label="Histórico da conversa">
            @if ($history->hasMorePages())
                <button type="button" class="assistant-chat__suggestion" wire:click="nextPage('{{ $history->getPageName() }}')"
                    wire:loading.attr="disabled" x-bind:disabled="busy">Mais antigas</button>
            @endif
            @unless ($history->onFirstPage())
                <button type="button" class="assistant-chat__suggestion" wire:click="previousPage('{{ $history->getPageName() }}')"
                    wire:loading.attr="disabled" x-bind:disabled="busy">Mais recentes</button>
            @endunless
        </nav>
    @endif

    <div class="assistant-chat__transcript" x-ref="transcript" role="log" aria-label="Conversa" aria-live="polite">
        <div class="assistant-chat__content">
            @if ($messages === [])
                <div class="assistant-chat__welcome" x-show="!busy">
                    <div class="assistant-chat__orb" aria-hidden="true"><x-heroicon-s-sparkles /></div>
                    <p class="assistant-chat__title">{{ $title }}</p>
                    <p class="assistant-chat__description">{{ $description }}</p>
                </div>
            @endif

            @foreach ($messages as $item)
                @if ($item['role'] === 'user')
                    <article class="assistant-chat__user" wire:key="{{ $field }}-message-{{ $item['key'] }}">
                        <span class="sr-only">Você</span>
                        <p>{{ $item['text'] }}</p>
                    </article>
                @else
                    <article class="assistant-chat__reply" wire:key="{{ $field }}-message-{{ $item['key'] }}">
                        <span class="assistant-chat__mark" aria-hidden="true"><x-heroicon-s-sparkles /></span>
                        <div class="assistant-chat__answer">
                            <span class="assistant-chat__author">Vendix</span>
                            <p class="assistant-chat__text">{{ $item['text'] }}</p>
                            @if ($item['url'] ?? null)
                                <a class="assistant-chat__link" href="{{ $item['url'] }}">
                                    {{ $item['label'] }} <x-heroicon-o-arrow-up-right />
                                </a>
                            @endif
                        </div>
                    </article>
                @endif
            @endforeach

            <template x-if="busy">
                <div class="assistant-chat__pending">
                    <article class="assistant-chat__user">
                        <span class="sr-only">Você</span>
                        <p x-text="pending"></p>
                    </article>
                    <div class="assistant-chat__reply">
                        <span class="assistant-chat__mark" aria-hidden="true"><x-heroicon-s-sparkles /></span>
                        <div class="assistant-chat__thinking" role="status">
                            <span class="assistant-chat__dots" aria-hidden="true"><i></i><i></i><i></i></span>
                            {{ $waitingText }}
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div class="assistant-chat__footer">
        <div class="assistant-chat__footer-inner">
            @if ($enabled)
                <form class="assistant-chat__composer" x-on:submit.prevent="ask()">
                    <label class="sr-only" for="{{ $field }}-chat-input">{{ $placeholder }}</label>
                    <textarea id="{{ $field }}-chat-input" x-ref="input" x-model="draft" x-bind:readonly="busy" rows="1"
                        maxlength="{{ $limit }}" required placeholder="{{ $placeholder }}"
                        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-chat-error" @enderror
                        x-on:keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); $el.form.requestSubmit() }"></textarea>
                    <button type="submit" class="assistant-chat__send" x-bind:disabled="busy || !draft.trim()" aria-label="Enviar mensagem" title="Enviar mensagem">
                        <x-heroicon-o-arrow-up />
                    </button>
                </form>
                @error($field)
                    <p id="{{ $field }}-chat-error" class="assistant-chat__error" role="alert">{{ $message }}</p>
                @enderror
            @else
                <p class="assistant-chat__unavailable">{{ $unavailableText }}</p>
            @endif

            @if (isset($suggestions))
                <div class="assistant-chat__suggestions" aria-label="{{ $studio ? 'Ideias de aparência' : 'Consultas rápidas' }}">
                    {{ $suggestions }}
                </div>
            @endif
        </div>
    </div>
</section>
