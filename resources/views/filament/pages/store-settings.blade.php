<x-filament-panels::page>
    @once
        <style>
            .store-banners {
                display: grid;
                gap: 12px;
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
                margin: 0 0 1.25rem;
            }
            .store-banner {
                overflow: hidden;
                border: 1px solid rgba(15, 23, 42, 0.12);
                border-radius: 12px;
                background: #fff;
            }
            .store-banner img { display: block; width: 100%; height: 128px; object-fit: cover; }
            .store-banner__row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: 10px 12px;
                font-size: 13px;
            }
            .store-banner__actions { display: flex; flex-wrap: wrap; gap: 6px; }
            .store-logo-preview {
                display: block;
                width: 80px !important;
                height: 80px !important;
                max-width: 80px;
                object-fit: contain;
                object-position: center;
                background: #f8f5f2;
                border-radius: 12px;
            }
        </style>
    @endonce

    <form wire:submit="save">
        {{ $this->form }}
        <div style="margin-top: 1rem;">
            <x-filament::button type="submit">
                Salvar configurações
            </x-filament::button>
        </div>
    </form>

    <div style="margin-top: 2rem;">
        <h2 class="fi-section-header-heading" style="font-size: 1rem; font-weight: 600; margin-bottom: .75rem;">Banners da vitrine</h2>
        <div class="store-banners">
            @forelse ($banners as $banner)
                <article class="store-banner" wire:key="banner-{{ $banner->id }}">
                    <img src="{{ $banner->imageUrl() }}" alt="">
                    <div class="store-banner__row">
                        <span>{{ $banner->title ?: 'Sem título' }}</span>
                        <div class="store-banner__actions">
                            <x-filament::button color="gray" size="sm" wire:click="mountAction('editBanner', { bannerId: {{ $banner->id }} })" type="button">
                                Editar
                            </x-filament::button>
                            <x-filament::button color="danger" size="sm" wire:click="removeBanner({{ $banner->id }})" type="button">
                                Remover
                            </x-filament::button>
                        </div>
                    </div>
                </article>
            @empty
                <p style="font-size: 14px; color: #64748b;">Nenhum banner ainda.</p>
            @endforelse
        </div>

        <form wire:submit="addBanner">
            {{ $this->bannerForm }}
            <div style="margin-top: 1rem;">
                <x-filament::button type="submit" color="gray">
                    Adicionar banner
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
