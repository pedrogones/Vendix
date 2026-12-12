@php
    $status = $exception->getStatusCode();
    $request = request();
    $base = rtrim($request->getBasePath(), '/');
    $home = $base.'/';
    $homeLabel = 'Voltar ao início';
    $returnPath = $home;
    $returnLabel = $homeLabel;
    $multiStore = config('tenancy.enabled');
    $onCentral = $multiStore && $request->getHost() === config('tenancy.central_host');
    $storeUnavailable = $status === 404 && $request->attributes->getBoolean('store_unavailable');

    if ($storeUnavailable) {
        $appUrl = parse_url((string) config('app.url')) ?: [];
        $port = isset($appUrl['port']) ? ':'.$appUrl['port'] : '';
        $home = ($appUrl['scheme'] ?? $request->getScheme()).'://'.config('tenancy.central_host').$port.$base.'/';
        $returnPath = $home;
        $returnLabel = 'Ir para o Vendix';
    } elseif ($onCentral && $request->is('central', 'central/*')) {
        $returnPath = $base.'/central';
        $returnLabel = 'Voltar à Central';
    } elseif ((! $multiStore || ! $onCentral) && $request->is('admin', 'admin/*')) {
        $returnPath = $base.'/admin';
        $returnLabel = 'Voltar ao painel';
    }

    [$title, $description] = match ($status) {
        400 => ['Não foi possível abrir esta página', 'Confira o endereço e tente novamente.'],
        401 => ['Entre para continuar', 'Esta página exige uma sessão ativa. Volte ao início para entrar na sua conta.'],
        402 => ['Pagamento necessário', 'Conclua o pagamento para acessar este recurso.'],
        403 => ['Acesso restrito', 'Sua conta não tem permissão para acessar esta página. Se precisar de acesso, fale com o responsável pela operação.'],
        404 => $storeUnavailable
            ? ['Loja indisponível', 'Esta loja não está disponível neste endereço. Confira o link que você recebeu.']
            : ['Página não encontrada', 'Confira o endereço ou use o botão abaixo para continuar.'],
        405 => ['Ação indisponível nesta página', 'Abra a página inicial e tente realizar a ação novamente.'],
        408 => ['A solicitação demorou demais', 'Verifique sua conexão antes de tentar novamente.'],
        409 => ['Esta ação entrou em conflito', 'Abra a página novamente para conferir as informações atualizadas.'],
        410 => ['Esta página foi removida', 'Use a página inicial para encontrar o que você precisa.'],
        413 => ['O arquivo é grande demais', 'Reduza o tamanho do arquivo antes de enviar novamente.'],
        415 => ['Formato incompatível', 'Confira os formatos aceitos antes de enviar novamente.'],
        419 => ['Sua sessão expirou', 'Abra a página novamente antes de reenviar o formulário.'],
        422 => ['Confira os dados enviados', 'Revise as informações e tente novamente.'],
        429 => ['Muitas tentativas em pouco tempo', 'Aguarde alguns instantes antes de tentar novamente.'],
        500 => ['Não foi possível concluir a operação', 'Ocorreu um erro interno. Aguarde alguns instantes e tente novamente.'],
        503 => ['Indisponível no momento', 'Estamos em manutenção ou com uma indisponibilidade temporária. Tente novamente em instantes.'],
        default => $status >= 500
            ? ['O serviço está indisponível', 'Aguarde alguns instantes e tente novamente.']
            : ['Não foi possível continuar', 'Confira o endereço ou volte ao início.'],
    };
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#2F5D50">
    <title>{{ $status }} · {{ $title }} | Vendix</title>
    <link rel="icon" href="{{ $base }}/assets/brand/logo-c.png" type="image/png">
    <style>
        :root {
            color-scheme: light;
            --folha: #2f5d50;
            --folha-deep: #23483e;
            --citrico: #d4a017;
            --tinta: #1a1f16;
            --tinta-soft: #5c6356;
            --papel: #f7f4ee;
            --linha: #e1e6dc;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100svh;
            display: grid;
            place-items: center;
            padding: clamp(1rem, 5vw, 3rem);
            color: var(--tinta);
            background: radial-gradient(ellipse at top left, #e7efe9, transparent 60%), var(--papel);
            font-family: Manrope, system-ui, sans-serif;
            line-height: 1.5;
        }

        .error-shell { width: min(100%, 56rem); }

        .error-brand {
            display: inline-flex;
            align-items: center;
            gap: .625rem;
            margin-block-end: 1.125rem;
            color: var(--tinta);
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: -.04em;
            text-decoration: none;
        }

        .error-brand img { display: block; width: 2.125rem; height: 2.125rem; }

        .error-card {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(13rem, .55fr);
            overflow: hidden;
            background: #fff;
            border: 1px solid var(--linha);
            border-radius: 1.25rem;
            box-shadow: 0 1rem 3.5rem #23483e14;
        }

        .error-content { padding: clamp(1.25rem, 6vw, 3.5rem); }

        h1 {
            margin: 0;
            font-size: clamp(1.7rem, 4.5vw, 2.75rem);
            font-weight: 800;
            line-height: 1.12;
            letter-spacing: -.05em;
            overflow-wrap: anywhere;
        }

        .error-description {
            max-width: 45ch;
            margin: .85rem 0 0;
            color: var(--tinta-soft);
        }

        .error-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .625rem;
            margin-block-start: 1.5rem;
        }

        .error-link {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 2.75rem;
            padding: .625rem 1rem;
            border: 1px solid var(--linha);
            border-radius: .75rem;
            color: var(--folha-deep);
            font-size: .9375rem;
            font-weight: 750;
            text-align: center;
            text-decoration: none;
        }

        .error-link:hover { background: #e7efe9; }
        .error-link--primary { background: var(--folha); color: #fff; border-color: var(--folha); }
        .error-link--primary:hover { background: var(--folha-deep); }
        a:focus-visible { outline: 3px solid var(--folha); outline-offset: 3px; }

        .error-code {
            display: grid;
            place-items: center;
            align-content: center;
            gap: .75rem;
            padding: 1.5rem;
            background: linear-gradient(140deg, var(--folha), var(--folha-deep));
            color: var(--papel);
            font-size: clamp(3.25rem, 10vw, 6rem);
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            letter-spacing: -.06em;
            line-height: .95;
        }

        .error-code::after {
            content: '';
            width: 1.75rem;
            height: .25rem;
            background: var(--citrico);
            border-radius: 1rem;
        }

        @media (max-width: 40rem) {
            .error-card { grid-template-columns: minmax(0, 1fr); }
            .error-code { grid-row: 1; justify-items: start; }
        }

        @media (max-width: 24rem) {
            .error-link { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="error-shell">
        <header>
            <a class="error-brand" href="{{ $home }}">
                <img src="{{ $base }}/assets/brand/logo-c.png" alt="" width="34" height="34">
                <span>Vendix</span>
            </a>
        </header>
        <main class="error-card" aria-labelledby="error-title">
            <div class="error-content">
                <h1 id="error-title">{{ $title }}</h1>
                <p class="error-description">{{ $description }}</p>
                <div class="error-actions">
                    <a class="error-link error-link--primary" href="{{ $returnPath }}">{{ $returnLabel }}</a>
                    @if ($returnPath !== $home)
                        <a class="error-link" href="{{ $home }}">{{ $homeLabel }}</a>
                    @endif
                </div>
            </div>
            <div class="error-code" aria-label="Código de erro {{ $status }}">{{ $status }}</div>
        </main>
    </div>
</body>
</html>
