# Motor Central Vendix

A central administra o cadastro e o ciclo de vida das lojas. Cada loja usa o painel Vendix em /admin, sua vitrine em / e um banco MySQL próprio. As sessões, arquivos, cache e permissões das lojas são isolados por contexto. A central guarda o cadastro das lojas e a fila, com conta de administração própria em /central.

## Configuração da central

1. Crie um banco MySQL vazio para a central. Aponte DB_DATABASE para ele e configure a conexão com DB_CONNECTION=mysql e as variáveis DB_* individuais. A conta deve poder criar os bancos das lojas, executar as migrations e acessar o banco da loja adotada. Por padrão, os bancos novos têm nomes `vendix_<uuid>`. Em hospedagem que exige o prefixo da conta, defina `VENDIX_DB_PREFIX` com o prefixo e o sublinhado. Com `VENDIX_DB_PREFIX=ndevtec1_`, os nomes começam com `ndevtec1_vendix_`.
2. Defina VENDIX_TENANCY=true, VENDIX_CENTRAL_HOST e VENDIX_STORE_DOMAIN. Por exemplo, central.vendix.example e vendix.example. Configure APP_URL com o endereço da central, o DNS dos subdomínios, TLS em produção e o roteamento de todos os hosts para o diretório public. Se houver proxy, preserve o cabeçalho Host e informe seu IP ou rede em VENDIX_TRUSTED_PROXIES.
3. Preserve a APP_KEY da instalação existente e configure o envio de e-mail. Use HTTPS e cookies seguros em produção. O armazenamento em storage/app/tenants deve ser compartilhado entre instâncias que atendam as mesmas lojas.
4. Execute os comandos da central:

    php artisan config:clear
    php artisan vendix:central-migrate --force
    php artisan vendix:central-admin responsavel@example.com --name="Administrador da plataforma"
    php artisan queue:work database --timeout=600 --tries=3

Em **Lojas → Nova loja**, informe nome e subdomínio e selecione um proprietário. Use o botão **+** ao lado do seletor para criar um proprietário na hora, ou cadastre-o em **Proprietários**. O cadastro aceita nome, e-mail, CPF, telefone, data de nascimento e senha inicial opcional.

O worker cria o banco da loja, roda as migrations, copia o proprietário como primeiro usuário com perfil **Admin** e envia um e-mail de boas-vindas. O proprietário entra em `/admin/login` com seu e-mail e a senha inicial, se definida, ou com a senha criada pelo link recebido. Cada loja gerencia sua própria senha depois do cadastro. Use **Tentar novamente** para retomar um provisionamento com falha.

Para uma loja ativa, use **Reenviar convite** ou **Enviar redefinição de senha** nas ações da loja. Essas mensagens usam o SMTP do Vendix e a fila da Central. Configure `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, as credenciais SMTP e `MAIL_FROM_ADDRESS` no `.env` para fazer a entrega. O link expira em uma hora e serve apenas para a loja indicada no e-mail.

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

Em um checkout de produção cuja `main` acompanha `origin/main`, atualize o código e instale as versões fixadas no `composer.lock`.

```sh
git pull --ff-only origin main &&
composer install --no-dev --optimize-autoloader &&
bash scripts/aplicar-entregas.sh --tenancy
```

O Composer instala as dependências PHP e prepara o Filament. O servidor usa os arquivos de `public/build` versionados no Git. Quando houver mudanças no frontend, gere o build no ambiente de desenvolvimento com `npm ci && npm run build` e inclua os arquivos atualizados no commit.

Se o Git acusar divergência, use `git fetch origin` e `git log --left-right --oneline HEAD...origin/main` para identificar os commits exclusivos. Use `git diff --name-only --diff-filter=U` para saber se há arquivos com conflito em uma fusão em andamento. Preserve os commits locais, as configurações da hospedagem e o diretório `storage` ao alinhar o checkout de produção com a `main`. Use `composer update` no desenvolvimento quando for necessário atualizar as dependências e versionar o novo lock.

O pós-deploy confere as versões do Filament e do Livewire e republica os assets do painel antes das migrations. O script aplica o esquema da Central e depois atualiza lojas ativas e suspensas. Ele preserva os bloqueios do cache da Central e sinaliza a reinicialização dos workers. Mantenha a fila sob um gerenciador de processos que relance o worker. Para atualizar uma loja específica, use `php artisan vendix:migrate-stores --store=loja-original --force`. O modo `VENDIX_TENANCY=false` mantém a operação de loja única durante a preparação. Use `--dry-run` no script para listar os comandos.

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

## Configurações da loja e vitrine

No painel da loja, **Loja → Configurações da loja** define nome fantasia, contato, horário, logo e banners. O header da vitrine usa o nome fantasia; o título grande do tema continua sendo campanha. Sem banner, o hero usa a cor do tema. A home da Central (`/`) descreve o produto, os planos (editáveis em `/central/planos`) e como ser cliente. O login do motor permanece em `/central/login`.

## Agente da vitrine (carrinho)

O chat público da loja usa o mesmo cliente Gemini estruturado, no contexto `storefront_shopper`. O Laravel classifica a fala, consulta só o catálogo, o carrinho e as zonas daquela loja e executa as ferramentas já existentes (`CartService`, checkout, cotação por bairro). Dúvidas de produto repetem nome, preço, promoção, estoque e descrição cadastrados; o modelo não inventa ficha técnica. Sem chave ou com JSON inválido, valem as regras antigas de intenção.

Configure GEMINI_STOREFRONT_API_KEY ou reutilize GEMINI_API_KEY. O modelo padrão é Gemini 3.5 Flash-Lite (`GEMINI_STOREFRONT_MODEL`). Há teto de 20 mensagens por sessão e 60 por loja a cada minuto, além do throttle HTTP do chatbot. Os eventos `storefront_agent.request` registram loja, intenção, origem da classificação e duração, sem o texto completo do prompt. [Release 4a](plans/2026-11-30-agente-vitrine-carrinho.md)

Os recebimentos podem ser consultados para hoje, ontem, últimos 7 dias ou últimos 30 dias. O Gemini classifica a intenção a partir do vocabulário operacional e do contexto do período. O Laravel interpreta o recorte a partir da pergunta, consulta os dados da loja e exibe os resultados no fuso de negócio usado no relatório. Os eventos store_assistant.request registram loja, resultado, tipo da consulta e duração.

Para o piloto com operadores, use a credencial do ambiente de homologação. Compare as respostas com as telas de usuários autorizados e teste a recusa com uma conta sem acesso a relatórios ou caixa. [Plano e aceite da Release 3](plans/2026-11-29-release-3-assistente-lojista.md)

## Homologação técnica com Gemini real

Em 30/11/2026, o Laravel usou a chave compartilhada `GEMINI_API_KEY` já configurada e o modelo Gemini 3.5 Flash-Lite. Foram provisionadas duas lojas fictícias, cada uma com seu banco no MySQL 8.4.13 descartável. O teste integrado passou com 90 asserções. As seis chamadas reais retornaram HTTP 200 e levaram entre 824 ms e 1.380 ms na amostra.

| Loja de teste | Vitrine publicada | Estoque baixo | Recebimentos de hoje |
|---|---|---|---|
| `piloto-roxo` | `#6D28D9`, Catálogo Violeta | 7 unidades do produto de teste | R$ 19,50 |
| `piloto-azul` | `#0F5866`, Catálogo Oceano | 12 unidades do produto de teste | R$ 47,00 |

- **Vitrine.** A proposta do chat mudou a cor e o título solicitados, preservando os demais campos. A prévia mostrou o tema da loja, o rascunho preservou a versão pública e a publicação atualizou somente a própria vitrine. A outra loja recebeu HTTP 404 ao tentar usar o link de prévia. A restauração de versões foi coberta pela suíte com respostas simuladas.
- **Assistente.** O chat consultou estoque baixo e recebimentos de hoje no banco de cada loja. Nas duas lojas, o atalho de recebimentos recusou o perfil sem acesso a relatórios antes de consultar a tabela de pagamentos. A suíte de tenancy foi reexecutada com 193 asserções e respostas simuladas do Gemini.
- **Ajustes validados.** O editor solicita ao Gemini o tema completo, incluindo os campos preservados. O Assistente recebe só a intenção do Gemini e determina o período de recebimentos no Laravel.

## Redesenho dos dois assistentes

Os dois chats têm uma tela inicial com sugestões, confirmação visual de envio e indicador enquanto a resposta é preparada. Ao iniciar a conversa, o campo passa para o rodapé e o histórico rola dentro do painel. Pressione **Enter** para enviar e **Shift + Enter** para inserir uma quebra de linha. Os atalhos do Assistente do lojista executam consultas rápidas. As sugestões do editor de vitrine preenchem o campo para revisão antes do envio.

Cada usuário tem um histórico por assistente no banco da própria loja. Ao voltar ao painel, a conversa reabre nas mensagens recentes. Use **Mais antigas** para consultar os trechos anteriores. Perguntas e respostas são criptografadas com a `APP_KEY`. O Assistente do lojista omite perguntas que identifica como privadas e revalida as permissões atuais antes de mostrar respostas com dados da operação. Ao atualizar, aplique as migrations das lojas com `php artisan vendix:migrate-stores --force`.

Em **Loja → Personalizar vitrine**, a conversa e a prévia aparecem lado a lado quando há espaço. Em telas estreitas, alterne entre **Conversa** e **Prévia da vitrine** para revisar a proposta na mesma sessão. O seletor da prévia simula desktop e celular. **Salvar rascunho** e **Publicar na vitrine** ficam no topo do editor. Quando uma paleta sugerida pelo Gemini tem baixo contraste, o Vendix ajusta os tons para manter o texto legível antes de renderizar a prévia.

O teste no Chrome cobriu 320, 390 e 1.440 px. No Piloto Roxo local, o Gemini respondeu à consulta de estoque e gerou uma paleta para “quero tudo bem rosinha”, confirmada na prévia móvel. A suíte de tenancy passou com 237 asserções no MySQL 8.4.13, incluindo a correção de contraste e os fluxos de rascunho, publicação e restauração.

## Preparar as duas lojas em homologação

Configure DNS e TLS para a Central e os subdomínios das duas lojas. Use um banco MySQL central de homologação separado dos bancos das lojas. No `.env` do servidor, ajuste os valores a seguir aos domínios e ao banco da Central.

```dotenv
APP_ENV=staging
APP_DEBUG=false
APP_URL=https://central.hml.example.com
VENDIX_TENANCY=true
VENDIX_CENTRAL_HOST=central.hml.example.com
VENDIX_STORE_DOMAIN=hml.example.com
VENDIX_DB_PREFIX=null
VENDIX_DB_PROVISIONER=mysql
VENDIX_ASSISTANT_STORES=piloto-roxo,piloto-azul
DB_CONNECTION=mysql
DB_DATABASE=vendix_hml_central
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
```

Preencha `APP_KEY`, `DB_HOST`, `DB_PORT`, `DB_USERNAME` e `DB_PASSWORD` conforme o ambiente. Configure o SMTP e o remetente para entregar os convites. Para usar a mesma chave do Gemini na vitrine, no Assistente e no chat da loja, preencha `GEMINI_API_KEY` e deixe `GEMINI_THEME_API_KEY`, `GEMINI_ASSISTANT_API_KEY` e `GEMINI_STOREFRONT_API_KEY` vazias. Os três contextos usam Gemini 3.5 Flash-Lite por padrão.

Depois de implantar o código e as dependências, aplique a configuração e rode o seeder a partir da raiz do projeto.

```sh
php artisan config:clear
bash scripts/aplicar-entregas.sh --tenancy
php artisan db:seed --class=PilotStoresSeeder
```

O seeder pede no terminal o e-mail do responsável por cada piloto que ainda precisa cadastrar. Pode ser o mesmo e-mail nas duas lojas. Ele cria `piloto-roxo` e `piloto-azul`, cada uma com seu banco, um administrador, um produto com estoque baixo e um recebimento fictício por Pix. As vitrines começam com o tema padrão. Na reexecução, o seeder lê os responsáveis já cadastrados e preserva senhas, vendas e personalizações. Se um dos slugs pertencer a uma loja cadastrada por outro fluxo, confira a loja na Central antes de prosseguir.

Crie o administrador da Central com `php artisan vendix:central-admin seu-email@example.com --name="Administrador da Central"` se ainda não houver uma conta. Com o worker da fila `database` rodando, entre em `/central/login`, abra **Lojas** e use **Reenviar convite** nas duas lojas. Cada responsável define sua senha pelo link recebido e acessa `/admin/login` no próprio subdomínio.

Em cada painel, peça uma paleta rosa em **Loja → Personalizar vitrine** e confira a proposta nas prévias desktop e celular. Em **Loja → Assistente do lojista**, envie “Quais produtos estão com estoque baixo?” e confira a resposta com os dados da própria loja. Teste também o atalho de recebimentos. A data do recebimento fictício é a data em que o seeder foi executado. Confira a cota e a cobrança da credencial Gemini do ambiente antes de liberar o piloto aos operadores. [Entregas e pendências](STATUS-RELEASES.md#pendências-de-produção)

### Provisionamento pelo cPanel

Quando a hospedagem gerencia a criação de bancos pelo cPanel, defina `VENDIX_DB_PROVISIONER=cpanel` e o prefixo da conta em `VENDIX_DB_PREFIX`. Use `ndevtec1_` se o painel da hospedagem mostrar esse prefixo. Em **Segurança → Gerenciar tokens de API**, crie um token para o Vendix e configure os campos abaixo no servidor. Use a URL HTTPS do próprio painel, normalmente na porta `2083`. [Tokens de API do cPanel](https://docs.cpanel.net/knowledge-base/security/how-to-use-cpanel-api-tokens/)

```dotenv
VENDIX_DB_PROVISIONER=cpanel
VENDIX_DB_PREFIX=ndevtec1_
VENDIX_CPANEL_URL=https://painel.hml.example.com:2083
VENDIX_CPANEL_USER=ndevtec1
VENDIX_CPANEL_API_TOKEN=
```

O Vendix cria cada banco pela UAPI HTTPS e atribui ao usuário `DB_USERNAME` acesso ao banco antes de rodar as migrations. Na reexecução, reaproveita o banco que a UAPI já criou e tenta novamente conceder acesso se o primeiro provisionamento tiver falhado. O nome do banco é salvo no cadastro da loja. Se um piloto já tiver falhado com outro prefixo, confira o nome salvo na Central antes de retomar o seeder. [Criação de bancos na UAPI](https://api.docs.cpanel.net/specifications/cpanel.openapi/database-management/mysql-create_database)

Depois de configurar o token no servidor, teste o acesso com uma consulta que exibe apenas a quantidade de bancos da conta.

```sh
php artisan config:clear
php artisan tinker --execute='dump(count(app(\App\Tenancy\CpanelDatabaseProvisioner::class)->databaseNames()));'
```

Com a consulta funcionando, retome `php artisan db:seed --class=PilotStoresSeeder --force` ou use **Tentar novamente** na Central para um cadastro com falha. Reinicie o worker se ele já estiver rodando para carregar a configuração atualizada.

Se o teste informar que recebeu uma página HTML, confira se `VENDIX_CPANEL_URL` aponta para o próprio cPanel e se o token pertence à conta configurada. O Vendix verifica o `status` da UAPI no JSON antes de avançar para o provisionamento.
