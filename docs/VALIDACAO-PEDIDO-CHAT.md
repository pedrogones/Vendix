# Vendix — pedido por conversa (contato, entrega, acompanhamento, handoff)

Data: 2026-10-31. Implementação local; nenhum comando aplicado ao banco da operação nesta sessão.

## Comportamento entregue

- Checkout do chat coleta nome + telefone, depois retirada ou entrega (endereço se entrega).
- Pedido grava `buyer_*`, `fulfillment_*`, `public_token`, `needs_human_help`.
- Loja: página **Pedidos do chat** para avançar status / cancelar atendimento / resolver handoff.
- Cliente: `/pedido/consultar` com número + telefone (throttle).
- Handoff: intent “atendente/humano” marca sessão e, se já houver pedido do telefone, a venda.

## Produção

```bash
bash scripts/aplicar-entregas.sh
```

O script aplica as migrations, as permissões aditivas e a limpeza de caches. Use `--dry-run` para conferir os comandos ou `--with-build` para recompilar o frontend no servidor.

Não usar `AclSeeder` completo em produção.

## Validação

```bash
php artisan test --filter=ChatOrderFlow
php artisan test --filter=SalesStockIntegrity
php artisan test --filter=ChatbotConversation
```

## Frete e operação de um turno

- O pós-deploy executa os seeders aditivos `DeliveryPermissionsSeeder` e `OperatorPermissionsSeeder` depois das migrations.
- Em **Vendas**, o Admin ativa uma **Tarifa de entrega** e cadastra os **Bairros de entrega** com as distâncias de referência da loja. O preço é a taxa base mais a distância vezes o preço por quilômetro, limitado ao raio da tarifa ativa.
- No chat, escolha entrega e informe rua, número e bairro. O resumo mostra subtotal, frete e total. Uma alteração de tarifa ou de carrinho pede nova confirmação. Para bairros sem cotação, o chat oferece outro bairro ou retirada.
- Com o papel **Operador**, abra o caixa, faça uma venda no PDV, receba um pedido de entrega pelo chat e pague/cancele outro pedido. Confira os itens e o frete no comprovante, a reposição no estoque, os lançamentos no relatório e o valor contado no fechamento.
- `php artisan test --filter='OperatorShiftTest|ChatOrderFlowTest'` exercita esse roteiro em banco de teste.
