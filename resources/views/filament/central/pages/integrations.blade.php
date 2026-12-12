@php
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament-panels::page>
    @once
        <style>
            .central-gemini {
                inline-size: 100%;
                max-inline-size: 62rem;
                min-inline-size: 0;
                --gemini-card-padding: clamp(1rem, 3vw, 2rem);
            }

            .central-gemini > .fi-section-header,
            .central-gemini > .fi-section-content-ctn > .fi-section-content {
                padding: var(--gemini-card-padding);
            }

            .central-gemini > .fi-section-content-ctn > .fi-section-content {
                container-type: inline-size;
            }

            .central-gemini__layout,
            .central-gemini__credentials,
            .central-gemini__form {
                display: grid;
                min-inline-size: 0;
                gap: 1.125rem;
            }

            .central-gemini__layout {
                align-items: start;
                gap: clamp(1rem, 3.5vw, 2rem);
            }

            .central-gemini__status .fi-badge {
                max-inline-size: 100%;
                white-space: normal;
            }

            .central-gemini__actions {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: .75rem 1rem;
            }

            .central-gemini__link {
                font-size: .875rem;
                text-decoration: underline;
                text-underline-offset: .2em;
            }

            .central-gemini__scope {
                border: 1px solid color-mix(in srgb, currentColor 11%, transparent);
                border-radius: .75rem;
                padding: 1.125rem;
                background: color-mix(in srgb, currentColor 3%, transparent);
            }

            .central-gemini__scope h3 { font-size: .875rem; font-weight: 650; }

            .central-gemini__scope ul {
                display: grid;
                gap: .7rem;
                margin: .875rem 0 0;
                padding: 0;
                list-style: none;
                font-size: .875rem;
            }

            .central-gemini__scope li { display: flex; align-items: center; gap: .625rem; }
            .central-gemini__scope svg { flex: none; inline-size: 1.125rem; block-size: 1.125rem; }
            .central-gemini__test { display: grid; justify-items: start; gap: .625rem; margin-block-start: 1.25rem; }
            .central-gemini__test p { font-size: .8125rem; }
            .central-gemini code { overflow-wrap: anywhere; }

            @container (min-width: 42rem) {
                .central-gemini__layout { grid-template-columns: minmax(0, 1.45fr) minmax(13rem, 1fr); }
            }
        </style>
    @endonce

    <x-filament::section class="central-gemini" :icon="Heroicon::OutlinedSparkles" icon-color="primary">
        <x-slot name="heading">Gemini</x-slot>
        <x-slot name="description">Uma chave de API compartilhada por todas as lojas.</x-slot>

        @if ($storageReady)
            <div class="central-gemini__layout">
                <div class="central-gemini__credentials">
                    <div class="central-gemini__status" role="status">
                        <x-filament::badge :color="$keyStatusColor">{{ $keyStatus }}</x-filament::badge>
                    </div>

                    <form wire:submit="save" class="central-gemini__form">
                        {{ $this->form }}

                        <div class="central-gemini__actions">
                            <x-filament::button type="submit" :icon="Heroicon::OutlinedCheck" wire:target="save">
                                Salvar chave
                            </x-filament::button>
                            <a class="central-gemini__link" href="https://aistudio.google.com/api-keys" target="_blank" rel="noopener noreferrer">
                                Abrir Google AI Studio
                            </a>
                        </div>
                    </form>
                </div>

                <div class="central-gemini__scope">
                    <h3>Onde a chave é usada</h3>
                    <ul>
                        @foreach ([
                            [Heroicon::OutlinedBuildingStorefront, 'IA da vitrine'],
                            [Heroicon::OutlinedChatBubbleLeftRight, 'Chatbot'],
                            [Heroicon::OutlinedSparkles, 'Assistente do lojista'],
                            [Heroicon::OutlinedQrCode, 'Consulta de produtos'],
                        ] as [$icon, $label])
                            <li>
                                <x-filament::icon :icon="$icon" />
                                <span>{{ $label }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="central-gemini__test">
                        <x-filament::button
                            type="button"
                            color="gray"
                            size="sm"
                            :icon="Heroicon::OutlinedSignal"
                            wire:click="testKey"
                            wire:target="testKey"
                        >
                            Testar busca Gemini
                        </x-filament::button>
                        <p>O teste consulta o Google com a configuração já salva.</p>
                        <div role="status">
                            @if ($testResult)
                                <x-filament::badge :color="$testResult['success'] ? 'success' : 'warning'">
                                    {{ $testResult['success'] ? 'Busca confirmada' : 'Busca indisponível' }}
                                </x-filament::badge>
                                <p>{{ $testResult['message'] }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @else
            <p>Crie a tabela de integrações no banco da Central com <code>php artisan migrate --path=database/central/2026_12_12_000001_create_central_integrations_table.php --force</code>.</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
