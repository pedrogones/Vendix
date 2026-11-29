<x-filament-panels::page>
    @assets
        <link rel="stylesheet" href="{{ asset('css/filament/customize-storefront.css') }}">
    @endassets

    <div class="storefront-editor">
        <div class="storefront-editor__toolbar">
            <p>
                @if ($publishedVersion)
                    Versão {{ $publishedVersion }} publicada
                @else
                    Tema padrão publicado
                @endif
            </p>
            <div class="storefront-editor__actions">
                <x-filament::button color="gray" wire:click="saveDraft" wire:loading.attr="disabled">Salvar rascunho</x-filament::button>
                <x-filament::button wire:click="publish" wire:loading.attr="disabled"
                    wire:confirm="Publicar as alterações atuais na vitrine desta loja?">Publicar na vitrine</x-filament::button>
            </div>
        </div>

        @error('themeState')
            <div class="storefront-editor__notice" role="alert">
                <span>{{ $message }}</span>
                <x-filament::button size="sm" color="gray" wire:click="reloadDraft">Recarregar rascunho</x-filament::button>
            </div>
        @enderror
        @if ($errors->has('theme') || $errors->has('theme.*'))
            <ul class="storefront-editor__errors" role="alert">
                @foreach ($errors->getMessages() as $field => $messages)
                    @if ($field === 'theme' || str_starts_with($field, 'theme.'))
                        @foreach ($messages as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    @endif
                @endforeach
            </ul>
        @endif

        <div class="storefront-editor__workspace">
            <section class="storefront-editor__card" aria-labelledby="theme-chat-title">
                <div class="storefront-editor__heading">
                    <h2 id="theme-chat-title">Conversa</h2>
                </div>
                <div class="storefront-editor__chat" role="log" aria-live="polite"
                    x-data x-init="$nextTick(() => { $el.scrollTop = $el.scrollHeight })"
                    x-on:theme-message.window="$nextTick(() => { $el.scrollTop = $el.scrollHeight })">
                    @forelse ($this->messages as $index => $message)
                        <p wire:key="theme-message-{{ $index }}" class="storefront-editor__bubble storefront-editor__bubble--{{ $message['role'] }}">
                            <span class="sr-only">{{ $message['role'] === 'user' ? 'Você' : 'Assistente' }}</span>
                            {{ $message['text'] }}
                        </p>
                    @empty
                        <p class="storefront-editor__bubble">
                            Descreva o visual que você quer. Por exemplo, “Use roxo escuro, um fundo claro e deixe o catálogo mais compacto”.
                        </p>
                    @endforelse
                    <p wire:loading wire:target="sendPrompt" class="storefront-editor__muted">Preparando a proposta…</p>
                </div>
                <form class="storefront-editor__composer" wire:submit="sendPrompt">
                    <label for="theme-prompt" class="sr-only">Descreva a aparência da vitrine</label>
                    <textarea id="theme-prompt" wire:model="prompt" wire:loading.attr="disabled" wire:target="sendPrompt" maxlength="600" rows="3" required
                        placeholder="O que você quer mudar na vitrine?" @disabled(! $hasAssistant)></textarea>
                    @error('prompt')
                        <p class="storefront-editor__errors" role="alert">{{ $message }}</p>
                    @enderror
                    @if ($hasAssistant)
                        <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="sendPrompt">Enviar</x-filament::button>
                    @else
                        <p class="storefront-editor__muted">O assistente precisa ser ativado pela plataforma. Use a edição manual.</p>
                    @endif
                </form>
            </section>

            <section class="storefront-editor__card"
                x-data="{
                    mobile: false,
                    scale: 1,
                    observer: null,
                    init() {
                        this.$nextTick(() => {
                            this.observer = new ResizeObserver(([entry]) => {
                                this.scale = Math.min(1, entry.contentRect.width / 900);
                            });
                            this.observer.observe(this.$refs.viewport);
                        });
                    },
                    destroy() { this.observer?.disconnect(); },
                }"
                aria-labelledby="theme-preview-title">
                <div class="storefront-editor__heading storefront-editor__heading--flex">
                    <h2 id="theme-preview-title">{{ $previewedVersion ? "Prévia da versão $previewedVersion" : 'Prévia da vitrine' }}</h2>
                    <div class="storefront-editor__switch" role="group" aria-label="Largura da prévia">
                        <button type="button" x-on:click="mobile = false" x-bind:aria-pressed="!mobile">Desktop</button>
                        <button type="button" x-on:click="mobile = true" x-bind:aria-pressed="mobile">Celular</button>
                    </div>
                </div>
                <div class="storefront-editor__viewport" x-ref="viewport" x-bind:class="{ 'storefront-editor__viewport--mobile': mobile }">
                    <iframe title="Prévia da vitrine da loja" src="{{ $previewUrl }}" sandbox="allow-same-origin"
                        x-bind:style="{ zoom: mobile ? 1 : scale }"></iframe>
                </div>
            </section>
        </div>

        <details class="storefront-editor__card storefront-editor__settings" @if (! $hasAssistant || $errors->has('theme.*')) open @endif>
            <summary>Editar aparência manualmente</summary>
            <div class="storefront-editor__fields">
                @foreach (['primary' => 'Cor principal', 'accent' => 'Cor de destaque', 'background' => 'Fundo'] as $key => $label)
                    <label>
                        {{ $label }}
                        <input type="color" wire:model="theme.{{ $key }}" aria-label="{{ $label }}">
                    </label>
                @endforeach
                <label>
                    Tipografia
                    <select wire:model="theme.typeface">
                        @foreach ($typefaces as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    Espaçamento
                    <select wire:model="theme.density">
                        @foreach ($densities as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="storefront-editor__checkbox">
                    <input type="checkbox" wire:model="theme.offers_first">
                    Mostrar ofertas antes do catálogo
                </label>
                <label class="storefront-editor__wide">
                    Título
                    <input type="text" wire:model="theme.headline" maxlength="80" placeholder="{{ config('app.company.name') }}">
                </label>
                <label class="storefront-editor__wide">
                    Texto de abertura
                    <textarea wire:model="theme.description" maxlength="180" rows="2"></textarea>
                </label>
                <div class="storefront-editor__wide">
                    <x-filament::button color="gray" wire:click="previewChanges" wire:loading.attr="disabled">Atualizar prévia</x-filament::button>
                </div>
            </div>
        </details>

        <section class="storefront-editor__card" aria-labelledby="theme-history-title">
            <div class="storefront-editor__heading"><h2 id="theme-history-title">Histórico de versões</h2></div>
            @forelse ($versions as $version)
                <div class="storefront-editor__version" wire:key="storefront-version-{{ $version->id }}">
                    <div>
                        <strong>Versão {{ $version->id }}</strong>
                        @if ($publishedVersion === $version->id)
                            <span class="storefront-editor__badge">Em uso</span>
                        @endif
                        <p class="storefront-editor__muted">
                            {{ $version->created_at->format('d/m/Y \à\s H:i') }}
                            @if ($version->restored_from_id)
                                · Restaurada da versão {{ $version->restored_from_id }}
                            @endif
                        </p>
                    </div>
                    <div class="storefront-editor__actions">
                        <x-filament::button size="sm" color="gray" wire:click="previewVersion({{ $version->id }})">Prévia</x-filament::button>
                        @if ($publishedVersion !== $version->id)
                            <x-filament::button size="sm" color="gray" wire:click="restoreVersion({{ $version->id }})" wire:loading.attr="disabled"
                                wire:confirm="Publicar a versão {{ $version->id }} e substituir o rascunho atual?">Restaurar</x-filament::button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="storefront-editor__empty storefront-editor__muted">As versões aparecem aqui depois da primeira publicação.</p>
            @endforelse
            @if ($versions->previousPageUrl() || $versions->hasMorePages())
                <div class="storefront-editor__version">
                    @if ($versions->previousPageUrl())
                        <x-filament::button size="sm" color="gray" wire:click="previousPage('themeVersions')">Mais recentes</x-filament::button>
                    @endif
                    @if ($versions->hasMorePages())
                        <x-filament::button size="sm" color="gray" wire:click="nextPage('themeVersions')">Mais antigas</x-filament::button>
                    @endif
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
