<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <form wire:submit="generate" class="space-y-4 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div>
                <label for="productId" class="text-sm font-medium">Produto</label>
                <select id="productId" wire:model="productId" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-950">
                    <option value="">Selecione</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                    @endforeach
                </select>
            </div>
            <p class="text-sm text-gray-500">O story usa a foto, o nome e o preço cadastrados. Nada é publicado no Instagram nem na vitrine.</p>
            <button type="submit" class="rounded-lg bg-amber-400 px-4 py-2 text-sm font-semibold text-gray-950">Montar story</button>
        </form>

        @if ($png !== '')
            <div class="space-y-4">
                <img src="data:image/png;base64,{{ $png }}" alt="Prévia do story" class="mx-auto w-full max-w-[280px] rounded-2xl shadow-lg">
                <div class="space-y-2 text-sm">
                    <p class="font-medium">{{ $headline }}</p>
                    <p class="whitespace-pre-line text-gray-600 dark:text-gray-300">{{ $caption }}</p>
                </div>
                <button type="button" wire:click="download" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white">Baixar PNG</button>
            </div>
        @endif
    </div>
</x-filament-panels::page>
