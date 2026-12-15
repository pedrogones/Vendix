<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#f9f7f1" />
    <title>Vendix | Abra sua loja online</title>
    <meta name="description" content="Abra sua loja online com o Vendix. Cuidamos da plataforma para você vender no balcão, gerenciar seu estoque e receber pedidos pela vitrine." />
    <link rel="icon" href="{{ asset_('assets/brand/logo-c.png') }}" type="image/png" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/central.css') }}?v={{ @filemtime(public_path('css/central.css')) }}">
</head>
<body>
    <a class="skip-link" href="#conteudo">Ir para o conteúdo</a>

    <header class="nav">
        <div class="wrap nav__inner">
            <a href="{{ url('/') }}" class="nav__brand">
                <img src="{{ asset_('assets/brand/logo-a.png') }}" alt="Vendix">
            </a>
            <nav class="nav__links" aria-label="Navegação principal">
                <a href="#recursos">Recursos</a>
                <a href="#como">Como funciona</a>
                <a href="#planos">Planos</a>
            </nav>
            <div class="nav__actions">
                <a class="nav__login" href="{{ $centralLogin }}">Entrar na Central</a>
                <a class="btn btn--dark" href="#cliente">Quero abrir uma loja <x-storefront-icon name="arrow" /></a>
            </div>
            <details class="nav__mobile" id="mobile-menu">
                <summary>Menu</summary>
                <nav class="nav__mobile-links" aria-label="Navegação principal">
                    <a href="#recursos">Recursos</a>
                    <a href="#como">Como funciona</a>
                    <a href="#planos">Planos</a>
                    <a href="{{ $centralLogin }}">Entrar na Central</a>
                    <a class="btn btn--dark" href="#cliente">Quero abrir uma loja <x-storefront-icon name="arrow" /></a>
                </nav>
            </details>
        </div>
    </header>

    <main id="conteudo" tabindex="-1">
        <section class="hero" aria-labelledby="hero-title">
            <img class="hero__image" src="{{ asset('assets/brand/central-shopkeeper.jpg') }}" alt="" width="1536" height="1024" fetchpriority="high">
            <div class="wrap hero__inner">
                <div class="hero__copy">
                    <h1 id="hero-title">Abra sua loja <em>online</em> com o Vendix</h1>
                    <p class="lead">Cuidamos da plataforma. Você vende no balcão, gerencia seu estoque e recebe pedidos na sua vitrine online.</p>
                    <div class="btn-row">
                        <a class="btn btn--gold" href="{{ $contactChat }}" target="_blank" rel="noopener">Quero abrir uma loja <x-storefront-icon name="arrow" /></a>
                        <a class="btn btn--outline" href="{{ $pilotUrl }}">Ver loja piloto <x-storefront-icon name="arrow" /></a>
                    </div>
                </div>
            </div>
        </section>

        <section id="recursos" class="section" aria-labelledby="resources-title" tabindex="-1">
            <div class="wrap">
                <div class="section__head section__head--split">
                    <h2 id="resources-title">Tudo que sua<br>loja precisa.</h2>
                    <p class="lead">O Vendix reúne a operação de quem vende no balcão e atende clientes pela internet.</p>
                </div>
                <div class="features">
                    <article class="feature feature--counter">
                        <span class="feature__icon"><x-storefront-icon name="receipt" /></span>
                        <h3>PDV, estoque e caixa</h3>
                        <p>Registre vendas no balcão com baixa de estoque. Consulte recebimentos e estoque com o assistente do lojista e acompanhe trocas e devoluções.</p>
                    </article>
                    <article class="feature feature--store">
                        <span class="feature__icon"><x-storefront-icon name="bag" /></span>
                        <h3>Vitrine e pedidos</h3>
                        <p>Personalize seu catálogo. Seus clientes montam a sacola e combinam pagamento e entrega com a loja pelo chat.</p>
                        <a class="text-link" href="{{ $pilotUrl }}">Explorar loja piloto <x-storefront-icon name="arrow" /></a>
                    </article>
                    <article class="feature feature--central">
                        <span class="feature__icon"><x-storefront-icon name="home" /></span>
                        <h3>Hospedagem e manutenção</h3>
                        <p>A equipe Vendix cadastra sua loja no Motor Central e cuida da hospedagem e das atualizações. Sua equipe acessa o painel da loja.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="como" class="section section--green" aria-labelledby="steps-title" tabindex="-1">
            <div class="wrap onboarding">
                <div class="section__head">
                    <h2 id="steps-title">Como sua loja entra no ar</h2>
                    <p class="lead">Do primeiro contato até o primeiro pedido na vitrine.</p>
                </div>
                <ol class="steps">
                    <li>
                        <h3>Converse com a gente</h3>
                        <p>Conte como sua loja funciona e combine com a equipe o pacote para sua operação.</p>
                    </li>
                    <li>
                        <h3>Ative o acesso da sua equipe</h3>
                        <p>Cadastramos sua loja na Central. O responsável recebe o convite para criar a senha do painel.</p>
                    </li>
                    <li>
                        <h3>Publique a vitrine</h3>
                        <p>Configure o catálogo e compartilhe o endereço da loja para receber pedidos online enquanto vende pelo PDV.</p>
                    </li>
                </ol>
            </div>
        </section>

        <section id="planos" class="section" aria-labelledby="plans-title" tabindex="-1">
            <div class="wrap">
                <div class="section__head section__head--split">
                    <h2 id="plans-title">Planos Vendix</h2>
                    <p class="lead">Conheça os planos para operar sua loja com a plataforma gerenciada pela equipe Vendix. Consulte a gente para combinar a contratação e o valor.</p>
                </div>
                <div class="plans">
                    @forelse ($plans as $plan)
                        <article class="plan{{ $loop->index === 1 ? ' plan--featured' : '' }}">
                            <h3>{{ $plan->name }}</h3>
                            @if ($plan->tagline)
                                <p class="plan__tag">{{ $plan->tagline }}</p>
                            @endif
                            <ul>
                                @foreach ($plan->includeLines() as $line)
                                    <li>{{ $line }}</li>
                                @endforeach
                            </ul>
                            <p class="plan__price">{{ $plan->price_label }}</p>
                            <a class="btn {{ $loop->index === 1 ? 'btn--dark' : 'btn--outline' }}" href="{{ $planChat($plan) }}" target="_blank" rel="noopener">Tenho interesse neste plano <x-storefront-icon name="arrow" /></a>
                        </article>
                    @empty
                        <div class="plans__empty">
                            <p>Os pacotes ainda não foram publicados na Central.</p>
                            <a class="text-link" href="{{ $contactChat }}" target="_blank" rel="noopener">Consultar nossa equipe <x-storefront-icon name="arrow" /></a>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        <section id="cliente" class="section contact" aria-labelledby="contact-title" tabindex="-1">
            <div class="wrap contact__inner">
                <h2 id="contact-title">Vamos colocar sua loja no ar?</h2>
                <div>
                    <p class="lead">Fale com a gente para conhecer os planos e abrir sua loja no Vendix.</p>
                    <div class="btn-row">
                        <a class="btn btn--dark" href="{{ $contactChat }}" target="_blank" rel="noopener">Falar com a equipe <x-storefront-icon name="arrow" /></a>
                    </div>
                </div>
            </div>
        </section>

        <section id="open-source" class="section" aria-labelledby="open-source-title" tabindex="-1">
            <div class="wrap contact__inner">
                <h2 id="open-source-title">Vendix Open Source</h2>
                <p class="lead">Estamos avaliando uma edição para agências e equipes técnicas instalarem, adaptarem e operarem o Vendix em infraestrutura própria, com serviços opcionais de implantação e suporte.</p>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="wrap site-footer__inner">
            <span>© {{ date('Y') }} Vendix</span>
            <nav aria-label="Links do rodapé">
                <a href="{{ $pilotUrl }}">Loja piloto</a>
                <a href="#open-source">Open Source</a>
                <a href="{{ $centralLogin }}">Entrar na Central</a>
            </nav>
        </div>
    </footer>

    <script>
        const mobileMenu = document.getElementById('mobile-menu');

        mobileMenu.addEventListener('click', (event) => {
            if (event.target.closest('a')) {
                mobileMenu.open = false;
            }
        });

        mobileMenu.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && mobileMenu.open) {
                mobileMenu.open = false;
                mobileMenu.querySelector('summary').focus();
            }
        });
    </script>
</body>
</html>
