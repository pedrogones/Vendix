# Release 4b — Configuração da loja, vitrine e central

**Status.** Implementada. Complementa [4a — Agente da vitrine e carrinho](2026-11-30-agente-vitrine-carrinho.md). Painéis internos (`/admin` da loja e `/central`) permanecem Filament; esta entrega não “amadurece” PDV, estoque ou caixa.

**Homologação de referência.** Vitrine [piloto-roxo](https://piloto-roxo.vendix.ndevtecnologia.com.br/) (hero “naamã Imports”, header “Piloto Roxo”, contato “nao informado”). Central pública [vendix.ndevtecnologia.com.br](https://vendix.ndevtecnologia.com.br/) + login em `/central`.

## Superfícies

| Superfície | Host | Papel |
|---|---|---|
| Vitrine | `{loja}.vendix…` `/` | Catálogo e pedido do cliente |
| Portal do cliente | mesmo host `login` / `register` | Conta do comprador (já existe; só herda identidade da loja) |
| Admin da loja | `{loja}…/admin` | Operação — considerado maduro; só ganha **Configurações da loja** e gestão de banners |
| Admin central | `vendix…/central` | Ciclo de vida das lojas — maduro |
| Site do produto | `vendix…/` | Marketing da plataforma (hoje `portal.home`) |

Dois sites públicos: **vitrine da loja** e **site da central**. Dois admins: **tenant** e **central**.

## Problema 1 — Identidade estática vs. dado real

Não é que o nome seja um literal no Blade. Com tenancy, `StoreRuntime` já copia `Store::company()` (`name`, `cnpj`, `phone`, `address` do cadastro **central** da loja) para `config('app.company')`. A vitrine e o chatbot leem isso.

O que quebra na homologação:

- **Duas fontes de “nome”.** Header, title e chat usam `company.name` (Piloto Roxo). O H1 usa `theme.headline` (naamã Imports). Headline é campanha do editor de tema, não razão social. Sem regra, parece nome estático errado.
- **Contato vazio vira placeholder.** `Telefone nao informado` / `Endereco nao informado` são fallbacks do `VitrineController`, não campos editáveis na vitrine.
- **`.env` `COMPANY_*`.** Continua sendo a identidade da instalação **sem** tenancy e da adoção. Com tenancy ligado, a vitrine não deve depender do env da central.
- **Tema ≠ loja.** Cores, tipografia, densidade e headline de campanha estão em `storefront_themes`. Não há logo, banners, horário, Instagram, mensagem de entrega.

Pendência explícita: **configurações do site da loja** — tudo que a vitrine, o portal, o recibo, o convite e o agente 4a mostram como informação real.

## Configurações da loja (fonte da verdade)

Nova página no painel da loja, grupo **Loja**, ao lado de Personalizar vitrine: **Configurações**.

Campos (todos no banco do tenant, com espelho dos dados de contato no registro central da loja quando fizer sentido para convite/adoção):

| Grupo | Campos | Onde aparece |
|---|---|---|
| Identidade | Nome fantasia, razão social opcional, CNPJ | Header, title, rodapé, recibo, chat |
| Contato | Telefone WhatsApp, endereço, bairro/cidade, mapa/texto de referência | Hero, rodapé, agente (“onde vocês ficam?”) |
| Operação | Horário, retirada no local sim/não, texto de entrega | Vitrine e agente |
| Marca | Logo, favicon, cor de fallback do hero (pode espelhar `theme.primary`) | Header, PWA/aba |
| Social | Instagram, Facebook, etc. (URLs) | Rodapé |
| Jurídico | Texto curto de política / aviso | Rodapé da vitrine |

Regras:

- Nome fantasia **obrigatório**. Headline do tema é opcional: se vazio, o H1 usa o nome fantasia.
- Header, logo alt, chat e `og:title` **sempre** o nome fantasia, nunca a headline de campanha.
- Publicar configuração não passa pelo histórico de tema. Tema continua rascunho/publicar/restaurar só para visual.
- O cadastro da loja na Central (nome, CNPJ, telefone, endereço) sincroniza para esses campos na criação/adoção. O lojista edita na loja; a Central pode continuar mostrando o contato operacional para suporte.

## Problema 2 — Vitrine “apagada”

Hoje: fundo em cor, hero tipográfico, uma faixa de ofertas vazia, grid único, chat flutuante. Serve de fallback. Não compete com o que o lojista vê no Zé Delivery e no iFood.

Referências (prints anexos à conversa):

- **Zé Delivery (4 primeiras telas + detalhe + ofertas):** marca forte, hero com **campanha/banner**, busca no centro, **trilho de categorias com ícone**, bloco “como funciona”, prova social/cobertura, rodapé de app. Catálogo em carrosséis por categoria, card com foto, preço, selo de oferta. PDP com foto, preço, stepper de quantidade, ação principal.
- **iFood (home):** mais **arejado**, hero leve, **dois caminhos grandes** (ex.: Restaurante / Mercado), atalhos em pílula, faixas editoriais, cards de estabelecimento. Menos “campanha gritante”, mais hierarquia e branco.

A vitrine Vendix mistura os dois, no recorte de **uma loja** (não marketplace):

| Bloco | Puxa do Zé | Puxa do iFood | Dado |
|---|---|---|---|
| Topo sticky | Logo + Pedir/Entrar | Leve, busca visível | Logo e nome da **configuração** |
| Hero | Banner de campanha full-bleed | Se não houver banner: cartões/CTA limpos, não só cor chapada | Banners **ou** cor de fallback + headline |
| Busca | “Buscar no catálogo” persistente | Campo largo, pouco chrome | Produtos da loja |
| Categorias | Trilho horizontal com imagem/ícone | Pílulas + atalho Todas | `Category` ativas com produto |
| Ofertas | Carrossel com selo % | Faixa editorial “Ofertas” | `onPromotion()` |
| Catálogo | Cards foto + preço | Grid arejado, sem card morto | Produtos ativos |
| PDP (nova ou drawer) | Foto, preço, quantidade, adicionar | Página clara, voltar | Mesmo produto; **carrinho 4a** |
| Como pedir | Três passos ilustrados | Dois CTAs (chat / catálogo) | Textos da configuração |
| Rodapé | Contato, social, jurídico | Leve | Configuração |

Carrinho visual (ícone + drawer) consome o `CartService` da 4a. Sem a 4a, o drawer só lista e manda abrir o chat; com a 4a, adicionar no card e no chat é o mesmo pedido.

### Banners

Cor de fundo do tema **é fallback**, não o hero definitivo.

- Tabela no tenant (`storefront_banners` ou JSON versionado no tema publicado): imagem (disk do tenant), título, subtítulo opcional, link (`#catalogo`, produto, URL interna), ordem, ativo, recorte desktop/mobile.
- No máximo uns 5 slides. Sem imagem válida, aquele slide some; se **nenhum** banner ativo, o hero usa cor + headline + CTAs (comportamento atual melhorado).
- Gestão: na **Configurações** ou em aba de **Personalizar vitrine**. Upload no storage da loja (`/media`). A prévia do editor de tema mostra os banners publicados + rascunho.
- O assistente de tema (R2) **não** gera imagem; só pode sugerir headline/cores. Banner é arquivo do lojista.

Contraste: texto sobre banner escurece com overlay; se a imagem falhar o teste de contraste, força overlay.

## Problema 3 — Central parece landing genérica

`https://vendix.ndevtecnologia.com.br/` já é honesta (não promete gateway, diz o que o PDV faz). Visualmente não conta a história como as quatro primeiras telas do Zé: **marca, campanha, como funciona, onde/como entrar**.

A home da **central** (host sem tenant) vira o site do produto, no espírito Zé, conteúdo Vendix:

1. **Hero.** Marca Vendix, uma frase de operação (balcão, estoque, vitrine), CTA **Ver uma loja piloto** (piloto-roxo) e **Falar para ser cliente**. Sem banner de Black Friday de terceiro.
2. **Como funciona.** Três cartões: cadastra a loja na Central → equipe vende no `/admin` → cliente pede na vitrine. Ilustrações simples, não print infinito.
3. **O que já existe.** PDV, estoque, pedido no chat, vitrine, assistente do lojista — o que a landing atual lista, em faixas mais visuais.
4. **Planos e pacotes.** Bloco comercial **editável na Central** (não hardcode no Blade). Enquanto não houver billing: três cards de conteúdo (ex. Loja piloto / Loja + vitrine / Central multi-loja) com o que entra em cada um, “sob consulta” e CTA de contato. É informação, não checkout SaaS falso.
5. **Como ser cliente.** Passos: conversa → cadastro da loja no motor → convite do responsável → subdomínio + vitrine. Link para `/central/login` só para quem já é operador da plataforma.
6. **Prova.** Lojas piloto públicas (roxo; azul quando o DNS existir), sem inventar “milhares de lojas”.

Login Filament da Central permanece em `/central`. Esta página não substitui o painel; é o **site**. Textos em PT-BR. O login Filament em inglês é polimento menor (locale `pt_BR`) e pode entrar nesta fatia se for barato.

## Implementação

1. **Modelo `StoreSettings` (tenant)** + sync pontual com colunas de contato do `Store` central. Página Filament **Configurações**. Permissão aditiva `manage-store-settings` no Admin.
2. **VitrineController** passa `store` (configuração) e `theme` (visual) separados. Blade novo (ou parcials) com os blocos da tabela acima. Manter prévia autenticada e CSP atuais.
3. **Banners** no storage do tenant; validar mime/tamanho; servir em `/media`. Fallback de cor documentado no editor.
4. **Portal** (`login`/`register`) usa logo e nome da configuração, não `APP_NAME` da central.
5. **`portal.home`** no host central: layout novo. Conteúdo de planos em tabela **central** (`platform_pages` / `platform_plans`) editável por um resource simples no painel central, para não republicar código a cada preço.
6. **Testes.** Tenancy: loja A e B com nomes, telefones e banners distintos; HTML da A não vaza a B; hero sem banner usa cor; com banner usa `<img>` do `/media` da loja. Feature: home da central renderiza planos cadastrados.

## Critérios de aceitação

| Verificação | Resultado esperado |
|---|---|
| Nome fantasia ≠ headline | Header “Piloto Roxo”, H1 campanha se houver, title com fantasia. |
| Telefone e endereço preenchidos na Configuração | Vitrine, rodapé e respostas do agente 4a iguais, sem “nao informado”. |
| Loja sem banner | Hero com cor do tema + CTAs. |
| Loja com 2 banners | Carrossel só daquela loja; a outra loja não vê as imagens. |
| Categoria com ícone/foto | Trilho no estilo Zé; sem ícone, pílula no estilo iFood. |
| PDP ou drawer | Preço igual ao card; adicionar cai no carrinho da 4a (ou abre o chat se 4a ainda não estiver no ar). |
| Home da central | Hero, como funciona, o que existe, planos, como ser cliente — em PT-BR. |
| `/central/login` | Continua o Motor Central; não some atrás da landing. |
| Painel `/admin` de vendas | Sem regressão visual além das novas páginas Loja. |

## Fora desta entrega

- Marketplace (várias lojas na mesma vitrine, “endereço para preço” do Zé).
- App iOS/Android.
- Gateway, fiado, variações SKU, múltiplas filiais — a landing da central **não** passa a prometê-los.
- Refatorar Filament de PDV/caixa/estoque.
- Geração de banner por IA.

## Ordem com a 4a

- **4b sozinha:** vitrine nova e configuração real; chat ainda rígido, mas já fala telefone/endereço certos.
- **4a sozinha:** conversa inteligente na vitrine atual.
- **As duas:** drawer de carrinho + chat no mesmo `CartService`, hero e “como pedir” alinhados às respostas do agente, central vendendo o produto que o piloto realmente mostra.

Implementação sugerida: Configurações + identidade na vitrine atual → banners + layout novo → home da central → encaixe do agente 4a no drawer.
