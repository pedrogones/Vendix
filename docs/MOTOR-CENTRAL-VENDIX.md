# Motor Central Vendix

A central administra o cadastro e o ciclo de vida das lojas. Cada loja usa o painel Vendix em /admin, sua vitrine em / e um banco MySQL próprio. As sessões, arquivos, cache e permissões das lojas são isolados por contexto. A central guarda o cadastro das lojas e a fila, com conta de administração própria em /central.

## Configuração da central

1. Crie um banco MySQL vazio para a central. Aponte DB_DATABASE para ele e configure a conexão com DB_CONNECTION=mysql e as variáveis DB_* individuais. A conta deve poder criar os bancos com prefixo vendix_, executar as migrations e acessar o banco da loja adotada.
2. Defina VENDIX_TENANCY=true, VENDIX_CENTRAL_HOST e VENDIX_STORE_DOMAIN. Por exemplo, central.vendix.example e vendix.example. Configure APP_URL com o endereço da central, o DNS dos subdomínios, TLS em produção e o roteamento de todos os hosts para o diretório public. Se houver proxy, preserve o cabeçalho Host e informe seu IP ou rede em VENDIX_TRUSTED_PROXIES.
3. Preserve a APP_KEY da instalação existente e configure o envio de e-mail. Use HTTPS e cookies seguros em produção. O armazenamento em storage/app/tenants deve ser compartilhado entre instâncias que atendam as mesmas lojas.
4. Execute os comandos da central:

    php artisan config:clear
    php artisan vendix:central-migrate --force
    php artisan vendix:central-admin responsavel@example.com --name="Administrador da plataforma"
    php artisan queue:work database --timeout=600 --tries=3

Em /central, abra Lojas e cadastre nome, subdomínio e responsável. O worker cria o banco, roda migrations, configura os papéis e envia o convite de senha. A loja fica indisponível enquanto o preparo não terminar. Use Tentar novamente para retomar uma criação com falha ou Reenviar convite se a loja já estiver ativa.

O Apache usa a regra do projeto para encaminhar /storage ao Laravel. No Nginx ou em outro servidor, encaminhe /storage e /media ao front controller ou remova o atalho público de arquivos legados do document root da central. O caminho storage/app/tenants deve ficar fora do document root.

## Adotar a loja atual

Primeiro ensaie com uma cópia do banco e dos arquivos existentes. Para a virada, faça backup verificável, pause escritas na operação antiga e mantenha o banco central separado do banco atual. Informe os identificadores reais no comando:

    php artisan vendix:adopt-store loja-original vendix_existente \
      --name="Nome da loja atual" \
      --public-files=/backup/vendix/storage/app/public \
      --private-files=/backup/vendix/storage/app/private \
      --force

A adoção reutiliza o banco indicado. Ela aplica as migrations pendentes e permissões aditivas, preservando usuários, credenciais e registros existentes. Os arquivos são copiados para o armazenamento da loja. Quando omitidas, as opções de arquivos usam os diretórios locais existentes do Vendix. Os dados de contato vêm das variáveis COMPANY_* da instalação original.

Confira o login, os saldos de estoque, os pedidos, as vendas e os comprovantes na loja adotada. As sessões mudam de escopo e exigem novo login. Se o host antigo for o host da central, configure VENDIX_LEGACY_REDIRECT_SLUG=loja-original para encaminhar os links GET antigos de vitrine e acompanhamento de pedido.

## Atualizações

    bash scripts/aplicar-entregas.sh --tenancy --dry-run
    bash scripts/aplicar-entregas.sh --tenancy

O script aplica o esquema da central e depois atualiza lojas ativas e suspensas. Ele preserva os bloqueios do cache da central e sinaliza a reinicialização dos workers. Mantenha a fila sob um gerenciador de processos que relance o worker. Para atualizar uma loja específica, use php artisan vendix:migrate-stores --store=loja-original --force. O modo VENDIX_TENANCY=false mantém a operação de loja única durante a preparação.

## Validação isolada

A suíte em tests/Tenancy exige MySQL descartável e os bancos vazios vendix_tenancy_test (central) e vendix_legacy_test (origem simulada). Configure a conexão com a central e execute:

    APP_URL=http://central.vendix.test MAIL_MAILER=array \
    VENDIX_CENTRAL_HOST=central.vendix.test VENDIX_STORE_DOMAIN=vendix.test \
    VENDIX_LEGACY_REDIRECT_SLUG=loja-original VENDIX_TENANCY=true \
    VENDIX_TENANCY_TESTS=1 php vendor/bin/phpunit --do-not-cache-result tests/Tenancy

## Personalização da vitrine

Depois de aplicar o pós-deploy, administradores da loja podem abrir **Loja → Personalizar vitrine**. O editor inclui cores, título, texto de abertura, tipografia, espaçamento e ordem de ofertas e catálogo. A prévia usa a vitrine da própria loja e fica acessível ao editor por uma hora.

O Gemini 3.5 Flash-Lite é o modelo padrão do assistente. Configure GEMINI_THEME_API_KEY no ambiente do Laravel ou deixe vazio para reutilizar GEMINI_API_KEY. A configuração GEMINI_THEME_MODEL permite escolher outro modelo compatível com saídas estruturadas. Em produção, use uma chave com cobrança habilitada. A integração envia o texto do pedido, o histórico curto da conversa e os valores de aparência. A edição manual também funciona sem chave de IA.

Salvar rascunho mantém a versão pública. Publicar cria uma versão no histórico, e restaurar publica uma nova versão baseada na anterior. Alterações simultâneas exigem recarregar o rascunho para evitar sobrescrever o trabalho de outra sessão.

## Assistente do lojista

Depois do pós-deploy, o perfil Admin da loja recebe a permissão de abrir **Loja → Assistente do lojista**. A delegação usa a permissão use-store-assistant. Cada consulta também exige a permissão da tela correspondente. Os atalhos de ajuda e consulta funcionam mesmo quando o Gemini está indisponível.

Configure GEMINI_ASSISTANT_API_KEY para o chat ou reutilize GEMINI_API_KEY. O modelo padrão é Gemini 3.5 Flash-Lite, selecionável por GEMINI_ASSISTANT_MODEL. Para pilotar, configure VENDIX_ASSISTANT_STORES com os slugs separados por vírgula. Uma lista vazia habilita a página para todos os tenants ativos que tenham a permissão.

Os recebimentos podem ser consultados para hoje, ontem, últimos 7 dias ou últimos 30 dias. Os resultados exibem o fuso de negócio usado no relatório. A classificação enviada ao Gemini contém somente vocabulário operacional e o recorte solicitado. Os dados da loja e os cálculos permanecem no Laravel. Os eventos store_assistant.request registram loja, resultado, tipo da consulta e duração, sem gravar a conversa.

Valide primeiro uma conversa real em homologação com a credencial prevista para produção. Compare as respostas com as telas de usuários autorizados e teste a recusa com uma conta sem acesso a relatórios ou caixa. [Plano e aceite da Release 3](plans/2026-11-29-release-3-assistente-lojista.md)
