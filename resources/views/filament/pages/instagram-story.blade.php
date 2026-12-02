<x-filament-panels::page>
    <form wire:submit="generate">
        {{ $this->form }}
        <div style="margin-top: 1rem;">
            <x-filament::button type="submit">Montar story</x-filament::button>
        </div>
    </form>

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
</x-filament-panels::page>
