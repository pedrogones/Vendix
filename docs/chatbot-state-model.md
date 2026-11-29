# Vendix Chatbot - Modelo de Estados

## Objetivo
Motor conversacional determinístico (sem depender de IA para decidir), com IA opcional apenas para refinamento textual.

## Estados
- `idle`: aguardando intenção inicial.
- `awaiting_quantity`: aguardando quantidade do item escolhido.
- `awaiting_fulfillment_mode`: aguardando decisão entre retirada ou entrega.
- `awaiting_delivery_address`: aguardando endereço completo da entrega.
- `awaiting_delivery_neighborhood`: aguardando bairro para cálculo de taxa.
- `awaiting_payment_method`: aguardando forma de pagamento.
- `awaiting_confirmation`: aguardando confirmação final (`sim`/`nao`).

## Fluxo principal
1. `idle` -> `order_start` (cliente quer comprar / montar pedido)
2. `awaiting_quantity` (adiciona item ao carrinho)
3. `order_confirm` -> `awaiting_fulfillment_mode`
4. Se `pickup`: `awaiting_payment_method`
5. Se `delivery`: `awaiting_delivery_address` -> `awaiting_delivery_neighborhood` -> cálculo de distância/taxa -> `awaiting_payment_method`
6. `awaiting_confirmation`
7. `sim`: cria `Sale`, `SaleItems`, `Delivery` (quando aplicável), decrementa estoque
8. `nao`: volta para `idle` sem fechar pedido

## Intenções cobertas
- `product_lookup`
- `promotions_lookup`
- `order_start`
- `order_remove_item`
- `order_summary`
- `order_confirm`
- `delivery_info`
- `payment_info`
- `fallback`

## Mensagens fixas
Centralizadas em `config/chatbot.php` (`messages`).
Isso permite ajustar copy sem mexer na lógica de negócio.

## IA opcional (lado a lado)
- Serviço: `ReplySuggestionService`
- Função: somente reescrever resposta final em tom mais humano.
- Não altera regras, totais, estoque ou fluxo.
- Se indisponível/sem quota: resposta original determinística é mantida.
