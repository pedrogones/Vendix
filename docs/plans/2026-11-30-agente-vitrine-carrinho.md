# Release 4a — Agente da vitrine e carrinho inteligente

**Status.** Implementada em quatro estágios (transporte Gemini por contexto, dúvida de produto com dados reais, ferramentas de carrinho/entrega/checkout, limites/eventos/testes). Complementa [4b — Vitrine, configuração da loja e central](2026-11-30-vitrine-configuracao-central.md). Não altera o PDV, o caixa nem o painel interno do lojista.

**Homologação de referência.** [piloto-roxo](https://piloto-roxo.vendix.ndevtecnologia.com.br/) e [Motor Central](https://vendix.ndevtecnologia.com.br/).

## Problema

O pedido pela vitrine já existe: `CartService` por sessão da loja, máquina de estados em `ChatbotService` e cotação em `DeliveryQuoteService`. O cliente consegue consultar produto, montar pedido, informar contato, escolher retirada ou entrega e acompanhar o pedido.

A inteligência está **nichada e fixa**:

- `IntentClassifierService` só admite uma lista fechada (`product_lookup`, `order_start`, `delivery_info`, …). Sem intenção reconhecida, cai em regras e textos prontos.
- O classificador do lojista (`StoreQuestionClassifier`) ainda reduz a pergunta a um vocabulário operacional. Isso é correto **no painel**. Na vitrine o cliente não fala o jargão do sistema.
- Há **três caminhos Gemini** (`IntentClassifierService` HTTP solto, `GeminiStructuredClient` do lojista/tema, `ReplySuggestionService`). O mesmo tenant não reutiliza um agente com contexto.
- Preço, estoque, bairros e telefone da loja já vêm do banco do tenant (`StoreRuntime` injeta `app.company`). A conversa quase não usa esse catálogo para **tirar dúvida** (o que é o produto, se tem promoção, se entrega no bairro, o que falta no carrinho).

O carrinho continua sendo o mesmo objeto. O que muda é **quem interpreta a fala** e **quem responde com os dados reais daquela loja**.

## O que o cliente poderá fazer

No chat da vitrine da **própria loja** (mesmo host, mesmo MySQL, mesma sessão de carrinho):

| Fala | Comportamento esperado |
|---|---|
| “Esse Produto Roxo rende pra quantas pessoas?” | Resposta a partir da descrição, preço e promoção **deste** catálogo. Sem inventar ficha técnica. Se não houver dado, diz que não consta e oferece falar com a loja. |
| “Tem promoção hoje?” | Ofertas ativas da loja, iguais à faixa de ofertas da vitrine. |
| “Pode 2 do roxo e um de cada promoção” | Classifica itens, quantidade e adiciona via `CartService`. Ambiguidade pede escolha, como hoje. |
| “Tira um” / “o que tem no pedido?” | Remove ou resume o carrinho da sessão. |
| “Entrega no Centro?” | Usa zonas e cotação já existentes. Sem zona, explica retirada e telefone da **configuração da loja**. |
| “Fecha o pedido” | Segue a máquina atual (contato → retirada/entrega → confirmação). O modelo não grava venda; o Laravel confirma. |
| “Cadê meu pedido?” | Fluxo atual de consulta por telefone/token. |

O assistente do lojista e o editor de tema **não misturam** com esse agente. Compartilham transporte, chave, limites e isolamento. Cada um tem esquema e ferramentas do próprio contexto.

## Arquitetura

```
Cliente (vitrine) ──► ChatbotController (throttle, RequireStore)
                         │
                         ▼
                   StorefrontAgent          ◄── GeminiStructuredClient (mesmo do R2/R3)
                         │                       contexto: storefront_shopper
                         ├─ classifica intenção + entidades (JSON)
                         ├─ lê catálogo / tema / empresa / zonas  (MySQL do tenant)
                         └─ executa só ferramentas permitidas
                                │
                                ▼
                          CartService + ChatbotCheckoutService + DeliveryQuoteService
```

Contextos do mesmo agente (niches):

| Contexto | Superfície | Ferramentas | Escrita |
|---|---|---|---|
| `storefront_shopper` | Chat da vitrine | catálogo, carrinho, cotação, status de pedido, dados públicos da loja | carrinho e checkout da sessão |
| `store_operator` | Assistente do lojista (já existe) | estoque baixo, fila, caixa, recebimentos, ajuda | nenhuma |
| `storefront_theme` | Personalizar vitrine (já existe) | propor tema | rascunho só depois da confirmação do lojista |

Um único `GeminiStructuredClient`. Instrução, esquema e allowlist de ferramentas **por contexto**. Sem prompt único que “faz tudo”.

## Implementação

1. **Fonte de dados da loja.** O agente da vitrine lê nome, telefone, endereço, horário e texto de entrega da **configuração da loja** (entrega 4b), nunca de `COMPANY_*` do `.env` quando o tenancy está ativo. Headline de campanha é tema; identidade é configuração. [4b](2026-11-30-vitrine-configuracao-central.md).

2. **`StorefrontAgent` no tenant.** Entrada: mensagem, histórico curto da sessão, recorte do carrinho (itens, totais, etapa), lista pequena de produtos candidatos (busca local, não o catálogo inteiro no prompt), zonas de entrega resumidas, dados públicos da loja. Saída estruturada: `intent`, entidades (`product_ids`, `quantities`, `neighborhood`, `question`), `reply_mode` (`tool` ou `grounded_text`), texto sugerido. O Laravel valida o JSON, recusa intenção fora da lista e **recalcula** preços e frete nos serviços atuais.

3. **Ferramentas fechadas (Laravel).**  
   - `lookup_products` — busca no MySQL da loja (nome, categoria, ativo, promoção, saldo visível se a loja exibir estoque).  
   - `cart_add` / `cart_remove` / `cart_summary` — `CartService` com lock de sessão, igual hoje.  
   - `quote_delivery` — `DeliveryQuoteService`.  
   - `start_checkout` / `confirm_order` — só se a etapa da máquina permitir; senão o agente devolve o próximo passo (nome, telefone, bairro).  
   - `order_status` — `ChatOrderLookupService`.  
   - `store_public_info` — telefone, endereço, retirada, horário.  
   Qualquer outra ação (alterar preço, ver outra loja, pedir CPF/senha) é `unsupported`.

4. **Texto livre com chão.** Dúvida de produto (`product_question`) monta a resposta no Laravel com campos reais (nome, preço vigente, promoção, descrição). O modelo pode **redigir**, não inventar atributo. Se a confiança de produto for baixa, pede desambiguação com os candidatos da busca.

5. **Fallback.** Sem chave Gemini, timeout ou JSON inválido: manter `classifyWithRules` e os textos atuais, para o piloto não perder pedido. Atalhos da UI do chat (pedir, ver carrinho, ofertas) continuam disparando as mesmas ferramentas, sem modelo.

6. **Isolamento e abuso.** Carrinho e conversa já são por sessão + cookie `vendix-session_<tenant>`. Revalidar tenant a cada POST. Não enviar CPF, endereço completo de outros pedidos nem catálogo de outro host. Limites: reutilizar throttle do chatbot e teto por loja/minuto, no mesmo espírito do assistente do lojista. Eventos `storefront_agent.request` com loja, intent, duração e resultado — sem prompt completo por padrão.

7. **UI do chat.** A vitrine nova (4b) mostra carrinho persistente (drawer ou barra) alimentado pelo **mesmo** `CartService`. O chat deixa de ser o único lugar onde o pedido existe; as duas superfícies leem o mesmo resumo. Fechar venda pode ser pelo chat ou pelo drawer; os dois chamam o checkout atual.

## Critérios de aceitação

| Verificação | Resultado esperado |
|---|---|
| Duas lojas com catálogos e telefones distintos | A mesma pergunta devolve só dados da loja do host. Carrinho da A não aparece na B. |
| “quanto custa o X” com X existente | Preço igual ao card da vitrine (promoção incluída). |
| Pergunta sem dado no cadastro | Admite que não consta; não inventa peso, validade ou marca. |
| Adicionar / remover / resumir | `CartService` igual ao fluxo atual; totais batem com o checkout. |
| Entrega em bairro cadastrado vs. fora | Cotação ou recusa iguais ao fluxo manual de hoje. |
| Confirmar pedido | Cria `Sale` na fila da loja; Gemini não persiste venda sozinho. |
| Gemini indisponível | Regras antigas ainda montam pedido por palavras conhecidas. |
| Assistente do lojista | Intenções e permissões da R3 inalteradas. |

## Fora desta entrega

- Gateway de pagamento na conversa (o pedido continua pago no atendimento).
- Frete por mapa/GPS (a cotação por bairro permanece; a vitrine 4b só **explica** melhor as opções).
- Treinar um modelo próprio; o provedor continua Gemini com JSON estruturado.
- Redesign visual da vitrine e da landing da central (documento 4b).
- Reabrir o painel Filament de vendas, estoque ou caixa.

## Estágios entregues

1. **Transporte por contexto.** `GeminiAgent` + `AgentContext` (`storefront_shopper`, `store_operator`, `storefront_theme`). Classificador da vitrine em JSON estruturado; regras antigas se o provedor falhar.
2. **Dúvida de produto.** `ProductAnswerBuilder` responde só com nome, preço, promoção, estoque e descrição da loja. Sem ficha, admite que não consta.
3. **Ferramentas.** Lookup/add/remove/resumo de carrinho, cotação de bairro, checkout e status continuam nos serviços atuais. Identidade pública via `StorePublicProfile` (`app.company` do tenant).
4. **Limites, eventos e testes.** Teto por sessão/loja, `storefront_agent.request`, Feature do agente e isolamento em `tests/Tenancy`.

## Entrega

Código: agente da vitrine no tenant, ferramentas sobre os serviços de carrinho/checkout/entrega já existentes, unificação do transporte Gemini por contexto, testes de isolamento e de regressão do pedido por chat (`tests/Feature/ChatOrderFlowTest`, `tests/Tenancy`). Documentação de operação no Motor Central (chave, cotas, eventos).

A vitrine redesenhada consome esse agente; a configuração da loja alimenta as respostas de “onde fica / como entrega / como fala com a loja”. Sem a 4b o agente já funciona na vitrine atual; sem esta 4a a vitrine nova continua com conversa rígida.
