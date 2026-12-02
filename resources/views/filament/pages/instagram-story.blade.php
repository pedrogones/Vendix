<x-filament-panels::page>
    <div style="display: grid; gap: 1.25rem; align-items: start; grid-template-columns: minmax(0, 1fr) 280px;">
        <form wire:submit="generate">
            {{ $this->form }}
            <div style="margin-top: 1rem;">
                <x-filament::button type="submit">Montar story</x-filament::button>
            </div>
        </form>

        <aside style="border: 1px solid rgba(255,255,255,.12); border-radius: 12px; padding: 1rem;">
            <h2 style="margin: 0 0 .75rem; font-size: 1rem; font-weight: 700;">Modelo</h2>
            @php($savedTemplate = \App\Models\StoryTemplate::current())
            @if ($savedTemplate)
                <img src="{{ $savedTemplate->imageUrl() }}" alt="Modelo salvo" style="width: 100%; border-radius: 12px; margin-bottom: .75rem;">
            @else
                <div style="display: grid; place-items: center; min-height: 220px; margin-bottom: .75rem; border: 1px dashed rgba(255,255,255,.2); border-radius: 12px; opacity: .75;">
                    Nenhum modelo
                </div>
            @endif
            <form wire:submit="saveTemplate">
                {{ $this->templateForm }}
                <div style="margin-top: .75rem;">
                    <x-filament::button type="submit" color="gray">
                        {{ $savedTemplate ? 'Trocar modelo' : 'Guardar modelo' }}
                    </x-filament::button>
                </div>
            </form>
        </aside>
    </div>

    @if ($notice !== '')
        <p style="margin: 1rem 0 0; max-width: 42rem;">{{ $notice }}</p>
    @endif

    @if ($png !== '')
        <div style="margin-top: 1.5rem; display: grid; gap: 1rem; max-width: 320px;">
            <img src="data:image/png;base64,{{ $png }}" alt="Prévia do story" style="width: 100%; border-radius: 16px;">
            <div>
                <p style="margin: 0; font-weight: 700;">{{ $headline }}</p>
                <p style="margin: .35rem 0 0; white-space: pre-line;">{{ $caption }}</p>
            </div>
            <div>
                <x-filament::button type="button" color="gray" wire:click="download">Baixar PNG</x-filament::button>
            </div>
        </div>
    @endif

    <div style="margin-top: 2rem;">
        <h2 style="margin: 0 0 .75rem; font-size: 1rem; font-weight: 700;">Artes geradas</h2>
        @if ($history->isEmpty())
            <p style="margin: 0; opacity: .7;">Nenhuma arte salva ainda.</p>
        @else
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: .75rem;">
                @foreach ($history as $item)
                    <article>
                        <img src="{{ $item->imageUrl() }}" alt="{{ $item->product_name }}" style="width: 100%; border-radius: 12px;">
                        <p style="margin: .4rem 0 0; font-size: .8rem; font-weight: 700;">{{ $item->product_name }}</p>
                        <p style="margin: 0; font-size: .75rem; opacity: .7;">{{ $item->created_at->format('d/m H:i') }}</p>
                        <x-filament::button type="button" size="sm" color="gray" wire:click="downloadSaved({{ $item->id }})" style="margin-top: .35rem;">Baixar</x-filament::button>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
