<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
            <h2 class="mb-4 text-base font-semibold">Identidade da vitrine</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <label class="grid gap-1 text-sm">Nome fantasia *
                    <input type="text" wire:model="trade_name" maxlength="80" class="fi-input rounded-lg border px-3 py-2" required>
                </label>
                <label class="grid gap-1 text-sm">Razão social
                    <input type="text" wire:model="legal_name" maxlength="120" class="fi-input rounded-lg border px-3 py-2">
                </label>
                <label class="grid gap-1 text-sm">CNPJ
                    <input type="text" wire:model="cnpj" maxlength="20" class="fi-input rounded-lg border px-3 py-2">
                </label>
                <label class="grid gap-1 text-sm">Telefone / WhatsApp
                    <input type="text" wire:model="phone" maxlength="32" class="fi-input rounded-lg border px-3 py-2">
                </label>
                <label class="grid gap-1 text-sm md:col-span-2">Endereço
                    <input type="text" wire:model="address" maxlength="180" class="fi-input rounded-lg border px-3 py-2">
                </label>
                <label class="grid gap-1 text-sm">Cidade
                    <input type="text" wire:model="city" maxlength="80" class="fi-input rounded-lg border px-3 py-2">
                </label>
                <label class="grid gap-1 text-sm">Horário
                    <input type="text" wire:model="hours" maxlength="120" class="fi-input rounded-lg border px-3 py-2" placeholder="Seg a sáb · 8h–20h">
                </label>
                <label class="grid gap-1 text-sm md:col-span-2">Texto de entrega
                    <input type="text" wire:model="delivery_text" maxlength="240" class="fi-input rounded-lg border px-3 py-2">
                </label>
                <label class="flex items-center gap-2 text-sm md:col-span-2">
                    <input type="checkbox" wire:model="pickup_enabled"> Retirada no local
                </label>
                <label class="grid gap-1 text-sm">Instagram (URL)
                    <input type="url" wire:model="instagram" class="fi-input rounded-lg border px-3 py-2">
                </label>
                <label class="grid gap-1 text-sm">Facebook (URL)
                    <input type="url" wire:model="facebook" class="fi-input rounded-lg border px-3 py-2">
                </label>
                <label class="grid gap-1 text-sm md:col-span-2">Aviso jurídico / política
                    <textarea wire:model="legal_notice" maxlength="500" rows="3" class="fi-input rounded-lg border px-3 py-2"></textarea>
                </label>
                <label class="grid gap-1 text-sm">Cor de fallback do hero
                    <input type="text" wire:model="hero_fallback" placeholder="#6D28D9" class="fi-input rounded-lg border px-3 py-2">
                </label>
                <label class="grid gap-1 text-sm">Logo
                    <input type="file" wire:model="logo" accept="image/jpeg,image/png,image/webp">
                    @if ($setting->logoUrl())
                        <img src="{{ $setting->logoUrl() }}" alt="" class="mt-2 h-12 w-auto">
                    @endif
                </label>
                <label class="grid gap-1 text-sm">Favicon
                    <input type="file" wire:model="favicon" accept="image/jpeg,image/png,image/webp">
                </label>
            </div>
            @error('trade_name') <p class="mt-2 text-sm text-danger-600">{{ $message }}</p> @enderror
            <button type="submit" class="mt-4 rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white">Salvar configurações</button>
        </section>
    </form>

    <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
        <h2 class="mb-1 text-base font-semibold">Banners da vitrine</h2>
        <p class="mb-4 text-sm text-gray-500">Até 5 imagens. Sem banner, o hero usa a cor do tema ou o fallback.</p>
        <div class="mb-6 grid gap-3 md:grid-cols-2">
            @forelse ($banners as $banner)
                <article class="overflow-hidden rounded-lg border">
                    <img src="{{ $banner->imageUrl() }}" alt="" class="h-32 w-full object-cover">
                    <div class="flex items-center justify-between gap-2 p-3 text-sm">
                        <span>{{ $banner->title ?: 'Sem título' }}</span>
                        <button type="button" wire:click="removeBanner({{ $banner->id }})" class="text-danger-600">Remover</button>
                    </div>
                </article>
            @empty
                <p class="text-sm text-gray-500">Nenhum banner ainda.</p>
            @endforelse
        </div>
        <form wire:submit="addBanner" class="grid gap-3 md:grid-cols-2">
            <label class="grid gap-1 text-sm md:col-span-2">Imagem *
                <input type="file" wire:model="banner_image" accept="image/jpeg,image/png,image/webp" required>
            </label>
            <label class="grid gap-1 text-sm">Título
                <input type="text" wire:model="banner_title" maxlength="80" class="fi-input rounded-lg border px-3 py-2">
            </label>
            <label class="grid gap-1 text-sm">Link
                <input type="text" wire:model="banner_link" maxlength="240" placeholder="#catalogo" class="fi-input rounded-lg border px-3 py-2">
            </label>
            <label class="grid gap-1 text-sm md:col-span-2">Subtítulo
                <input type="text" wire:model="banner_subtitle" maxlength="180" class="fi-input rounded-lg border px-3 py-2">
            </label>
            @error('banner_image') <p class="text-sm text-danger-600 md:col-span-2">{{ $message }}</p> @enderror
            <button type="submit" class="rounded-lg border px-4 py-2 text-sm font-semibold">Adicionar banner</button>
        </form>
    </section>
</x-filament-panels::page>
