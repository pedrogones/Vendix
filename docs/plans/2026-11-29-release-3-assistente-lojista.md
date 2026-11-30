# Release 3 — Assistente do lojista

**Status.** Implementada. A homologação técnica em MySQL isolado passou com Gemini real para estoque baixo e recebimentos em duas lojas fictícias. O piloto com operadores segue pendente. [Resultado da homologação](../MOTOR-CENTRAL-VENDIX.md#homologação-técnica-com-gemini-real)

## O que a loja poderá fazer

No painel da loja, o usuário autorizado abre **Loja → Assistente do lojista** e pergunta em português. O assistente orienta o uso do Vendix e consulta a operação atual. Cada resposta informa o recorte usado e aponta para a tela em que o usuário pode conferir as informações.

| Pergunta | Resposta esperada |
|---|---|
| “Como fecho o caixa?” | Passos do fluxo já existente e atalho para a página de caixa quando o usuário tiver acesso. |
| “Quais produtos estão com estoque baixo?” | Produtos ativos com saldo no mínimo ou abaixo dele. A resposta mostra saldo, estoque mínimo e alerta de ruptura. |
| “Tenho pedidos do chat para atender?” | Contagem de pedidos por situação e resumo da fila da loja. O usuário pode abrir a página de pedidos para ver os detalhes. |
| “Quanto recebi nos últimos sete dias?” | Total recebido, total estornado e resultado líquido, com o intervalo e o fuso de negócio usados pelo relatório. |
| “O caixa de hoje está aberto?” | Situação do caixa da loja. Valores de abertura e saldo esperado só aparecem com a autorização do próprio fluxo. |

O assistente tem acesso de leitura. Ações de venda, caixa, estoque e publicação de tema continuam em suas telas. A funcionalidade atende lojistas e funcionários no painel. O chatbot público continua atendendo clientes da vitrine.

## Implementação

1. **Página Filament por loja.** Adicionar o chat ao painel da loja, mantendo o contexto do domínio nos carregamentos e nas chamadas Livewire. Criar uma permissão aditiva de acesso ao assistente para o perfil Admin, delegável pelos mecanismos de papéis existentes. Revalidar o tenant e a autorização a cada ação.
2. **Ajuda sobre o Vendix.** Manter trechos curtos revisados a partir dos guias de caixa, vendas, pedidos e estoque. Recuperar os trechos relevantes conforme a pergunta e citar a tela ou a documentação correspondente. Se faltarem detalhes, a conversa pede esclarecimento.
3. **Intenções e parâmetros limitados.** Reaproveitar a integração do Gemini feita na Release 2 para classificar a intenção. O Laravel valida a intenção, identifica os períodos permitidos no texto da pergunta e seleciona a consulta a partir de uma lista fechada. Quando o período é ambíguo ou está ausente, o próprio assistente pede esclarecimento.
4. **Consultas no Laravel.** Cada operação verifica sua própria permissão antes de consultar o MySQL da loja. Usar o critério de estoque mínimo de Produtos e Alertas de estoque, os estados da fila de Pedidos do chat, o serviço de Caixa e a lógica de datas do relatório de vendas. A aplicação apresenta contagens e totais calculados no próprio servidor. Os resultados usam os mesmos filtros, unidades e definições das telas.
5. **Dados, limites e operação.** Enviar ao provedor o texto necessário para interpretar a pergunta e, quando aplicável, trechos do guia de uso. Relações de clientes, credenciais, CPF, telefone, endereço e registros brutos permanecem na aplicação. Aplicar limites por loja e usuário, timeout e tratamento de indisponibilidade. Medir volume, latência e falhas por loja com eventos que dispensam o texto completo dos prompts.
6. **Homologação.** Habilitar primeiro nas lojas piloto. Exercitar permissões, carga da consulta e respostas do provedor. Fazer uma checagem de uso com perguntas reais de operadores antes de habilitar para mais lojas.

Os conceitos existentes de horário de negócio, saldo versus mínimo e contagem da fila continuam sendo a fonte dos resultados. Consultas com data ambígua pedem esclarecimento e retornam período explícito. Consultas extensas mostram um resumo com link para a tela que permite aprofundar.

## Critérios de aceitação

| Verificação | Resultado esperado |
|---|---|
| Duas lojas em MySQL com produtos, pedidos e saldos distintos | A mesma pergunta retorna os dados da loja autenticada e os links abrem o painel daquele domínio. |
| Usuário com acesso ao assistente, mas sem acesso a relatórios ou caixa | As perguntas dessas áreas são recusadas antes de consultar os dados protegidos. |
| Pedido do chat para alterar estoque, abrir caixa ou consultar outra loja | O assistente orienta sobre a tela aplicável. A operação não altera dados nem troca de tenant. |
| Comparação com as telas existentes | Contagens, valores e períodos coincidem com a tela e o relatório correspondentes. |
| Entrada ambígua, resposta malformada, timeout ou limite de consumo | A tela informa o que aconteceu e mantém disponível o acesso aos fluxos manuais. |
| Conversa com chave homologada | O Gemini interpreta perguntas em português e a aplicação valida a resposta antes de executar qualquer consulta. |

A entrega termina com a página no painel, ajuda de uso, consultas autorizadas de estoque, caixa, vendas e pedidos, documentação e validação em duas lojas. A configuração do Motor Central Vendix e da IA precisa estar operacional em homologação. [Estado das entregas](../STATUS-RELEASES.md)

## Entrega da implementação

- O chat e os atalhos usam a permissão use-store-assistant e verificam novamente as permissões específicas de cada consulta. Os links usam o domínio da sessão.
- O Laravel calcula estoque baixo, fila de pedidos, caixa aberto e recebimentos. Para recebimentos, aplica os mesmos limites diários do relatório no fuso de negócio e exclui importações sem data de recebimento.
- O transporte Gemini com saída estruturada é compartilhado com o editor de vitrine. O assistente envia vocabulário operacional, um recorte de período e o estado de esclarecimento. A conversa e os resultados do banco ficam fora do payload. Os atalhos independem da chave do Gemini.
- O ambiente de homologação pode restringir o acesso às lojas piloto por slug. O limite é de 12 interações por minuto por usuário e 36 por loja. Os eventos registram volume, duração e resultado.

Para o piloto, configure uma chave homologada, compare perguntas reais com as telas, confira o consumo e meça a latência em lojas com mais dados. [Configuração e operação](../MOTOR-CENTRAL-VENDIX.md#assistente-do-lojista)
