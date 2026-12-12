<x-filament::section>
    <x-slot name="heading">Dados para conferência</x-slot>

    <div style="overflow-wrap: anywhere">
        @if ($openFoodFactsLookup)
            <p class="font-medium">{{ $openFoodFactsLookup['name'] }}</p>

            @if ($openFoodFactsLookup['brand'])
                <p class="text-sm">Marca: {{ $openFoodFactsLookup['brand'] }}</p>
            @endif

            @if ($openFoodFactsLookup['quantity'])
                <p class="text-sm">Embalagem: {{ $openFoodFactsLookup['quantity'] }}</p>
            @endif

            <p class="mt-3 text-sm">
                Fonte <a class="underline" href="{{ $openFoodFactsLookup['url'] }}" target="_blank" rel="noopener noreferrer">Open Food Facts</a>
                · <a class="underline" href="https://opendatacommons.org/licenses/odbl/1-0/" target="_blank" rel="noopener noreferrer">ODbL</a>
            </p>
        @else
            <p style="white-space: pre-line">{{ $geminiLookup['text'] }}</p>

            <ul class="mt-3 space-y-1 text-sm" aria-label="Fontes da consulta">
                @foreach ($geminiLookup['sources'] as $source)
                    <li>
                        <a class="underline" href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">
                            {{ $source['title'] }}
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($geminiLookup['search_suggestions'])
                <iframe
                    class="mt-3 w-full border-0"
                    height="94"
                    title="Sugestões de pesquisa do Google"
                    sandbox="allow-popups allow-popups-to-escape-sandbox"
                    srcdoc="<!doctype html><meta charset='utf-8'><meta name='viewport' content='width=device-width'><meta http-equiv='Content-Security-Policy' content=&quot;default-src 'none'; style-src 'unsafe-inline'; img-src https: data:; base-uri 'none'&quot;><base target='_blank'>{{ $geminiLookup['search_suggestions'] }}"
                ></iframe>
            @endif
        @endif
    </div>
</x-filament::section>
