<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Vendix — gestão de loja com vitrine</title>
    <meta name="description" content="PDV, estoque, vitrine e pedido no chat. Cada loja no próprio banco. Sem promessa de gateway automático." />
    <link rel="icon" href="{{ asset_('assets/brand/logo-c.png') }}" type="image/png" />
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: Manrope, sans-serif; background: #fffdf8; color: #1A1F16; }
        .vx-hero { background: #2F5D50; color: #fff; }
        .vx-card { background: #fff; border: 1px solid rgba(26,31,22,.1); border-radius: 1.25rem; }
    </style>
</head>
<body>
    <header class="sticky top-0 z-40 border-b border-emerald-900/10 bg-[#2F5D50] text-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="{{ url('/') }}" class="flex items-center gap-2 font-extrabold">
                <img src="{{ asset_('assets/brand/logo-a.png') }}" alt="Vendix" class="h-8">
            </a>
            <nav class="hidden gap-6 text-sm font-semibold md:flex">
                <a href="#como">Como funciona</a>
                <a href="#recursos">O que já existe</a>
                <a href="#planos">Planos</a>
                <a href="#cliente">Ser cliente</a>
            </nav>
            <div class="flex gap-2">
                <a href="{{ $centralLogin }}" class="hidden rounded-full border border-white/40 px-4 py-2 text-sm font-bold md:inline">Entrar na Central</a>
                <a href="mailto:{{ $contact }}" class="rounded-full bg-[#D4A017] px-4 py-2 text-sm font-bold text-[#1A1F16]">Falar para ser cliente</a>
            </div>
        </div>
    </header>

    <section class="vx-hero px-4 py-16 md:py-24">
        <div class="mx-auto max-w-6xl">
            <p class="text-sm font-bold uppercase tracking-wide text-[#D4A017]">Motor Central Vendix</p>
            <h1 class="mt-3 max-w-3xl text-4xl font-extrabold leading-tight md:text-5xl">Gestão de loja com foco no balcão, estoque e vitrine</h1>
            <p class="mt-4 max-w-2xl text-lg text-white/85">Venda no PDV, controle estoque, publique o catálogo e receba pedido no chat. Cada loja no próprio MySQL.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ $pilotUrl }}" class="rounded-full bg-white px-5 py-3 font-bold text-[#2F5D50]">Ver uma loja piloto</a>
                <a href="mailto:{{ $contact }}" class="rounded-full border border-white/40 px-5 py-3 font-bold">Falar para ser cliente</a>
            </div>
        </div>
    </section>

    <section id="como" class="mx-auto max-w-6xl px-4 py-16">
        <h2 class="text-3xl font-extrabold">Como funciona?</h2>
        <div class="mt-8 grid gap-4 md:grid-cols-3">
            <article class="vx-card p-6"><p class="text-sm font-bold text-[#2F5D50]">1</p><h3 class="mt-2 font-extrabold">Cadastre a loja na Central</h3><p class="mt-2 text-slate-600">Subdomínio, responsável e convite de senha. O worker cria o banco da loja.</p></article>
            <article class="vx-card p-6"><p class="text-sm font-bold text-[#2F5D50]">2</p><h3 class="mt-2 font-extrabold">A equipe vende no /admin</h3><p class="mt-2 text-slate-600">PDV, estoque, caixa, pedidos do chat e configuração da vitrine.</p></article>
            <article class="vx-card p-6"><p class="text-sm font-bold text-[#2F5D50]">3</p><h3 class="mt-2 font-extrabold">O cliente pede na vitrine</h3><p class="mt-2 text-slate-600">Catálogo público, sacola e conversa. Pagamento do chat no atendimento da loja.</p></article>
        </div>
    </section>

    <section id="recursos" class="bg-[#F3F1EC] px-4 py-16">
        <div class="mx-auto max-w-6xl">
            <h2 class="text-3xl font-extrabold">O que já existe no Vendix hoje</h2>
            <ul class="mt-8 grid gap-3 md:grid-cols-2">
                <li class="vx-card p-5">PDV com baixa de estoque e recebimento manual</li>
                <li class="vx-card p-5">Estoque com histórico, troca e devolução</li>
                <li class="vx-card p-5">Vitrine personalizável e pedido por conversa</li>
                <li class="vx-card p-5">Assistente do lojista no painel da loja</li>
                <li class="vx-card p-5">Motor Central: várias lojas isoladas</li>
                <li class="vx-card p-5">Sem gateway automático — o pagamento do chat é no atendimento</li>
            </ul>
        </div>
    </section>

    <section id="planos" class="mx-auto max-w-6xl px-4 py-16">
        <h2 class="text-3xl font-extrabold">Planos e pacotes</h2>
        <p class="mt-2 max-w-2xl text-slate-600">Conteúdo comercial da Central. Não é checkout: o valor é combinado com a equipe.</p>
        <div class="mt-8 grid gap-4 md:grid-cols-3">
            @forelse ($plans as $plan)
                <article class="vx-card flex flex-col p-6">
                    <h3 class="text-xl font-extrabold">{{ $plan->name }}</h3>
                    @if ($plan->tagline)<p class="mt-1 text-sm text-slate-600">{{ $plan->tagline }}</p>@endif
                    <ul class="mt-4 flex-1 list-disc space-y-1 pl-5 text-sm">
                        @foreach ($plan->includeLines() as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-6 font-extrabold text-[#2F5D50]">{{ $plan->price_label }}</p>
                    <a href="mailto:{{ $contact }}" class="mt-4 rounded-full bg-[#D4A017] px-4 py-2 text-center text-sm font-bold">Quero esse pacote</a>
                </article>
            @empty
                <p>Os pacotes ainda não foram publicados na Central.</p>
            @endforelse
        </div>
    </section>

    <section id="cliente" class="bg-[#2F5D50] px-4 py-16 text-white">
        <div class="mx-auto max-w-6xl">
            <h2 class="text-3xl font-extrabold">Como ser cliente</h2>
            <ol class="mt-8 grid gap-4 md:grid-cols-4">
                <li class="rounded-2xl bg-white/10 p-4"><strong>1. Conversa</strong><p class="mt-2 text-sm text-white/80">Fale com a gente sobre a operação da loja.</p></li>
                <li class="rounded-2xl bg-white/10 p-4"><strong>2. Cadastro</strong><p class="mt-2 text-sm text-white/80">A loja entra no Motor Central.</p></li>
                <li class="rounded-2xl bg-white/10 p-4"><strong>3. Convite</strong><p class="mt-2 text-sm text-white/80">O responsável define a senha do /admin.</p></li>
                <li class="rounded-2xl bg-white/10 p-4"><strong>4. No ar</strong><p class="mt-2 text-sm text-white/80">Subdomínio, vitrine e PDV daquela loja.</p></li>
            </ol>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="mailto:{{ $contact }}" class="rounded-full bg-[#D4A017] px-5 py-3 font-bold text-[#1A1F16]">Falar para ser cliente</a>
                <a href="{{ $centralLogin }}" class="rounded-full border border-white/40 px-5 py-3 font-bold">Já opero a plataforma</a>
            </div>
        </div>
    </section>

    <footer class="px-4 py-8 text-sm text-slate-600">
        <div class="mx-auto flex max-w-6xl flex-wrap justify-between gap-3">
            <span>© {{ date('Y') }} Vendix</span>
            <a href="{{ $pilotUrl }}">Loja piloto</a>
        </div>
    </footer>
</body>
</html>
