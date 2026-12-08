<x-filament-panels::page>
    @assets
        <link rel="stylesheet" href="{{ asset('css/filament/customize-storefront.css') }}?v={{ filemtime(public_path('css/filament/customize-storefront.css')) }}">
    @endassets

    <div class="storefront-editor">
        <header class="storefront-editor__toolbar">
            <div>
                <h1>Personalizar vitrine</h1>
                <p>{{ $publishedVersion ? "Versão $publishedVersion publicada" : 'Tema padrão publicado' }}</p>
            </div>
            <div class="storefront-editor__actions">
                <x-filament::button color="gray" wire:click="saveDraft" wire:loading.attr="disabled">Salvar rascunho</x-filament::button>
                <x-filament::button wire:click="publish" wire:loading.attr="disabled"
                    wire:confirm="Publicar as alterações atuais na vitrine desta loja?">Publicar na vitrine</x-filament::button>
            </div>
        </header>

        @error('themeState')
            <div class="storefront-editor__notice" role="alert">
                <span>{{ $message }}</span>
                <x-filament::button size="sm" color="gray" wire:click="reloadDraft">Recarregar rascunho</x-filament::button>
            </div>
        @enderror
        @if ($errors->has('theme') || $errors->has('theme.*'))
            <ul class="storefront-editor__errors" role="alert">
                @foreach ($errors->getMessages() as $field => $fieldErrors)
                    @if ($field === 'theme' || str_starts_with($field, 'theme.'))
                        @foreach ($fieldErrors as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    @endif
                @endforeach
            </ul>
        @endif

        <div class="storefront-editor__workspace" data-panel="conversation" x-data="{ panel: 'conversation' }" x-bind:data-panel="panel">
            <div class="storefront-editor__tabs" role="group" aria-label="Área de trabalho da vitrine">
                <button type="button" x-on:click="panel = 'conversation'" aria-controls="theme-conversation" aria-pressed="true" x-bind:aria-pressed="panel === 'conversation'">
                    <x-heroicon-o-chat-bubble-left-right /> Conversa
                </button>
                <button type="button" x-on:click="panel = 'preview'" aria-controls="theme-preview" aria-pressed="false" x-bind:aria-pressed="panel === 'preview'">
                    <x-heroicon-o-eye /> Prévia da vitrine
                </button>
            </div>

            <x-vendix.assistant-chat id="theme-conversation" class="storefront-editor__conversation" studio
                name="Assistente de vitrine" title="Que cara sua vitrine vai ter?"
                description="Peça novas cores ou estilos e confira na prévia antes de publicar. Mudanças no nome da loja são salvas na hora."
                :messages="$messages" :history="$history" field="prompt" action="sendPrompt" :limit="600" :enabled="$hasAssistant"
                placeholder="Descreva sua ideia…" waiting-text="Criando uma proposta…"
                unavailable-text="O chat está indisponível. Abra a edição manual abaixo para alterar a vitrine.">
                @if ($hasAssistant)
                    <x-slot:suggestions>
                        <button type="button" class="assistant-chat__suggestion" x-bind:disabled="busy"
                            x-on:click="suggest('Crie uma paleta rosa para toda a vitrine, com fundo suave e detalhes pink.')">
                            <x-heroicon-o-swatch /> Paleta rosa
                        </button>
                        <button type="button" class="assistant-chat__suggestion" x-bind:disabled="busy"
                            x-on:click="suggest('Deixe o catálogo mais compacto e mostre as ofertas primeiro.')">
                            <x-heroicon-o-squares-2x2 /> Catálogo compacto
                        </button>
                    </x-slot:suggestions>
                @endif
            </x-vendix.assistant-chat>

            <section id="theme-preview" class="storefront-editor__card storefront-editor__preview"
                x-data="{
                    mobile: window.matchMedia('(max-width: 40rem)').matches,
                    width: 0,
                    height: 0,
                    observer: null,
                    get scale() { return this.mobile ? 1 : Math.min(1, (this.width || 900) / 900) },
                    init() {
                        this.$nextTick(() => {
                            this.observer = new ResizeObserver(([{ contentRect }]) => {
                                if (contentRect.width === 0 || contentRect.height === 0) return;
                                this.width = contentRect.width;
                                this.height = contentRect.height;
                            });
                            this.observer.observe(this.$refs.viewport);
                        });
                    },
                    destroy() { this.observer?.disconnect(); },
                }"
                aria-labelledby="theme-preview-title">
                <div class="storefront-editor__heading storefront-editor__heading--flex">
                    <h2 id="theme-preview-title"><x-heroicon-o-eye /> {{ $previewedVersion ? "Prévia da versão $previewedVersion" : 'Prévia da vitrine' }}</h2>
                    <div class="storefront-editor__switch" role="group" aria-label="Largura da prévia">
                        <button type="button" x-on:click="mobile = false" x-bind:aria-pressed="!mobile" aria-label="Prévia para desktop" title="Desktop"><x-heroicon-o-computer-desktop /></button>
                        <button type="button" x-on:click="mobile = true" x-bind:aria-pressed="mobile" aria-label="Prévia para celular" title="Celular"><x-heroicon-o-device-phone-mobile /></button>
                    </div>
                </div>
                <div class="storefront-editor__viewport" x-ref="viewport" x-bind:class="{ 'storefront-editor__viewport--mobile': mobile }">
                    <iframe title="Prévia da vitrine da loja" src="{{ $previewUrl }}" sandbox="allow-same-origin"
                        x-bind:style="{ zoom: scale, height: height ? `${Math.floor(height / scale)}px` : null }"></iframe>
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
                <div class="storefront-editor__banner-color" x-data>
                    <label>
                        Fundo da legenda do banner
                        <input type="color" value="#FFFFFF"
                            x-bind:value="$wire.theme.banner_background || '#FFFFFF'"
                            x-on:input="$wire.$set('theme.banner_background', $event.target.value, false)">
                    </label>
                    <button type="button" x-cloak x-show="$wire.theme.banner_background"
                        x-on:click="$wire.$set('theme.banner_background', null, false)">Usar fundo padrão</button>
                </div>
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
