<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Vendix — gestão de loja com vitrine</title>
    <meta name="description" content="PDV, estoque, vitrine e pedido no chat. Cada loja no próprio banco. Sem promessa de gateway automático." />
    <link rel="icon" href="{{ asset_('assets/brand/logo-c.png') }}" type="image/png" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/central.css') }}?v={{ @filemtime(public_path('css/central.css')) }}">
</head>
<body>
    <header class="nav">
        <div class="wrap nav__inner">
            <a href="{{ url('/') }}" class="nav__brand">
                <img src="{{ asset_('assets/brand/logo-a.png') }}" alt="Vendix">
            </a>
            <nav class="nav__links">
                <a href="#como">Como funciona</a>
                <a href="#recursos">O que já existe</a>
                <a href="#planos">Planos</a>
                <a href="#cliente">Ser cliente</a>
            </nav>
            <div class="nav__actions">
                <a href="{{ $centralLogin }}" class="btn btn--ghost" style="padding:.65rem 1rem;">Entrar na Central</a>
                <a href="{{ $contactChat }}" target="_blank" rel="noopener" class="btn btn--gold" style="padding:.65rem 1rem;">Falar para ser cliente</a>
            </div>
            <button type="button" class="btn btn--ghost nav__toggle" id="menu-toggle" aria-label="Abrir menu">Menu</button>
        </div>
        <nav class="wrap" id="mobile-nav">
            <a href="#como">Como funciona</a>
            <a href="#recursos">O que já existe</a>
            <a href="#planos">Planos</a>
            <a href="#cliente">Ser cliente</a>
            <a href="{{ $centralLogin }}">Entrar na Central</a>
            <a href="{{ $contactChat }}" target="_blank" rel="noopener">Falar para ser cliente</a>
        </nav>
    </header>

    <section class="hero">
        <div class="wrap hero__grid">
            <div class="hero__copy">
                <p class="kicker">Motor Central Vendix</p>
                <h1>Uma operação.<span>Várias lojas. Cada uma no seu banco.</span></h1>
                <p class="lead">Gestão de loja com foco no balcão, estoque e vitrine. O lojista vende no PDV, o cliente pede no catálogo ou no chat, a Central provisiona a loja — sem misturar dados.</p>
                <div class="btn-row">
                    <a class="btn btn--folha" href="{{ $pilotUrl }}">Ver uma loja piloto</a>
                    <a class="btn btn--ghost" href="{{ $contactChat }}" target="_blank" rel="noopener">Falar para ser cliente</a>
                </div>
            </div>
            <div class="stage" aria-hidden="true">
                <div class="window window--admin">
                    <div class="window__bar"><span class="window__dot"></span> Admin da loja · PDV</div>
                    <div class="mini-admin">
                        <div class="mini-side">
                            <p>Vendix</p>
                            <strong>Vendas</strong>
                            <p>Estoque</p>
                            <p>Caixa</p>
                        </div>
                        <div class="mini-main">
                            <div class="mini-kpi"><span>Hoje</span><span>Recebido</span><span>Estoque</span></div>
                            <div class="mini-line"></div>
                            <div class="mini-line"></div>
                            <div class="mini-line"></div>
                        </div>
                    </div>
                </div>
                <div class="window window--vitrine">
                    <div class="window__bar"><span class="window__dot"></span> Vitrine pública</div>
                    <div class="mini-vitrine">
                        <div class="mini-search"></div>
                        <div class="mini-cards"><span class="mini-card"></span><span class="mini-card"></span><span class="mini-card"></span></div>
                    </div>
                </div>
                <div class="window window--central">
                    <div class="window__bar"><span class="window__dot"></span> Central</div>
                    <div class="mini-central">
                        <div class="chip">piloto-roxo <i>ativa</i></div>
                        <div class="chip">piloto-azul <i>ativa</i></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="surfaces">
        <div class="wrap surfaces__grid">
            <article class="surface">
                <span class="surface__tag">Central</span>
                <h3>Motor das lojas</h3>
                <p>Cadastro, convite, subdomínio e banco MySQL isolado. Suspender e adotar sem misturar operação.</p>
            </article>
            <article class="surface">
                <span class="surface__tag">Loja · /admin</span>
                <h3>PDV, estoque e caixa</h3>
                <p>O painel que a equipe já usa no balcão: venda, estoque com histórico, pedidos do chat e vitrine.</p>
            </article>
            <article class="surface">
                <span class="surface__tag">Cliente</span>
                <h3>Vitrine e conversa</h3>
                <p>Catálogo daquela loja, sacola e pedido no chat. Pagamento do chat no atendimento — sem gateway automático.</p>
            </article>
        </div>
    </section>

    <section id="como" class="section section--paper">
        <div class="wrap">
            <div class="section__head">
                <p class="kicker">Do cadastro ao pedido</p>
                <h2>Como funciona?</h2>
            </div>
            <div class="steps">
                <article class="step">
                    <div class="step__n">1</div>
                    <h3>Cadastre a loja na Central</h3>
                    <p>Subdomínio, responsável e convite de senha. O worker cria o banco da loja.</p>
                </article>
                <article class="step">
                    <div class="step__n">2</div>
                    <h3>A equipe vende no /admin</h3>
                    <p>PDV, estoque, caixa, pedidos do chat e configuração da vitrine.</p>
                </article>
                <article class="step">
                    <div class="step__n">3</div>
                    <h3>O cliente pede na vitrine</h3>
                    <p>Catálogo público, sacola e conversa. Pagamento do chat no atendimento da loja.</p>
                </article>
            </div>
        </div>
    </section>

    <section id="recursos" class="section">
        <div class="wrap">
            <div class="section__head">
                <p class="kicker">Já no ar</p>
                <h2>O que já existe no Vendix hoje</h2>
                <p class="lead">Não é roadmap. É o que a loja usa no dia a dia.</p>
            </div>
            <ul class="live">
                <li><span class="live__mark">✓</span> PDV com baixa de estoque e recebimento manual</li>
                <li><span class="live__mark">✓</span> Estoque com histórico, troca e devolução</li>
                <li><span class="live__mark">✓</span> Vitrine personalizável e pedido por conversa</li>
                <li><span class="live__mark">✓</span> Assistente do lojista no painel da loja</li>
                <li><span class="live__mark">✓</span> Motor Central: várias lojas isoladas</li>
                <li><span class="live__mark">✓</span> Sem gateway automático — o pagamento do chat é no atendimento</li>
            </ul>
        </div>
    </section>

    <section id="planos" class="section section--paper">
        <div class="wrap">
            <div class="section__head">
                <p class="kicker">Comercial</p>
                <h2>Planos e pacotes</h2>
                <p class="lead">Conteúdo comercial da Central. Não é checkout: o valor é combinado com a equipe.</p>
            </div>
            <div class="plans">
                @forelse ($plans as $plan)
                    <article class="plan{{ $loop->index === 1 ? ' plan--featured' : '' }}">
                        <h3>{{ $plan->name }}</h3>
                        @if ($plan->tagline)<p class="plan__tag">{{ $plan->tagline }}</p>@endif
                        <ul>
                            @foreach ($plan->includeLines() as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                        <p class="plan__price">{{ $plan->price_label }}</p>
                        <a class="btn {{ $loop->index === 1 ? 'btn--folha' : 'btn--ghost' }}" href="{{ $planChat($plan) }}" target="_blank" rel="noopener">Quero esse pacote</a>
                    </article>
                @empty
                    <p>Os pacotes ainda não foram publicados na Central.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section id="cliente" class="section section--folha">
        <div class="wrap">
            <div class="section__head">
                <p class="kicker">Parceria</p>
                <h2>Como ser cliente</h2>
            </div>
            <div class="path">
                <article><strong>1. Conversa</strong><p>Fale com a gente sobre a operação da loja.</p></article>
                <article><strong>2. Cadastro</strong><p>A loja entra no Motor Central.</p></article>
                <article><strong>3. Convite</strong><p>O responsável define a senha do /admin.</p></article>
                <article><strong>4. No ar</strong><p>Subdomínio, vitrine e PDV daquela loja.</p></article>
            </div>
            <div class="btn-row">
                <a class="btn btn--gold" href="{{ $contactChat }}" target="_blank" rel="noopener">Falar para ser cliente</a>
                <a class="btn btn--ghost-light" href="{{ $centralLogin }}">Já opero a plataforma</a>
            </div>
        </div>
    </section>

    <footer class="site-footer">
        <div class="wrap">
            <span>© {{ date('Y') }} Vendix</span>
            <a href="{{ $pilotUrl }}">Loja piloto</a>
        </div>
    </footer>
    <script>
        document.getElementById('menu-toggle')?.addEventListener('click', () => {
            document.getElementById('mobile-nav')?.classList.toggle('is-open');
        });
    </script>
</body>
</html>
