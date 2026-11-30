# Vendix — entregas e pendências

Atualizado em 30/11/2026.

## Entregue

| Área | O que está no código | Verificação |
|---|---|---|
| Vendas, estoque e caixa | PDV, baixa e devolução de estoque, recebimentos e estornos, fechamento de caixa, troca e devolução parcial. Relatórios usam as datas de confirmação, recebimento e estorno para cada indicador. | Suíte de regressão com 80 testes. A suíte dedicada de concorrência passou em MySQL 8.4.13 com 6 testes na validação da atualização da operação. |
| Pedidos e entregas | Pedido pelo chat com retirada ou cotação de frete por bairro, fila de atendimento, pagamento, cancelamento e acompanhamento pelo cliente. | 14 testes de pedidos, entregas e caixa no MySQL 8.4.13. Atualização de uma instalação simulada preservou dados e permissões e passou na reexecução. |
| Release 1 — Motor Central Vendix | Painel central, provisionamento de lojas e convites, suspensão e reativação. Banco MySQL próprio por loja, com escopo por subdomínio em rotas, sessões, cache, filas, arquivos e permissões. Comando de adoção para a instalação existente. | Adoção de uma loja simulada e criação de outra pelo painel no MySQL 8.4.13. Pós-deploy executado nas duas lojas. [Guia de implantação](MOTOR-CENTRAL-VENDIX.md) |
| Release 2 — Personalização da vitrine | Editor visual manual e por conversa, prévia desktop e celular, rascunho, publicação e restauração com histórico por loja. O assistente usa Gemini 3.5 Flash-Lite com resposta estruturada. | Proposta de cor e título, prévia, rascunho e publicação verificados com Gemini real em duas lojas fictícias no MySQL 8.4.13. Suíte anterior com 142 asserções e respostas simuladas, incluindo restauração. [Homologação técnica](MOTOR-CENTRAL-VENDIX.md#homologação-técnica-com-gemini-real) |
| Release 3 — Assistente do lojista | Chat e atalhos de ajuda e consulta de estoque baixo, fila de pedidos, caixa e recebimentos. Leitura no MySQL da própria loja, permissões por consulta, limites de consumo e métricas de uso. | Estoque baixo e recebimentos validados por chat com Gemini real em duas lojas fictícias. A recusa por permissão foi validada pelo atalho nos dois bancos. Suíte de tenancy reexecutada com 193 asserções e respostas simuladas. [Detalhes da Release 3](plans/2026-11-29-release-3-assistente-lojista.md) |
| Redesenho dos assistentes | Interface de chat compartilhada com sugestões e indicador de resposta. A vitrine tem prévia lado a lado em telas largas e alternância entre conversa e prévia em telas estreitas. As paletas do Gemini recebem ajuste de contraste quando necessário. | Chrome em 320, 390 e 1.440 px. Gemini real respondeu sobre estoque e gerou uma paleta rosa, conferida na prévia móvel do Piloto Roxo. Suíte de tenancy com 237 asserções no MySQL 8.4.13. [Redesenho dos dois assistentes](MOTOR-CENTRAL-VENDIX.md#redesenho-dos-dois-assistentes) |
| Release 4a — Agente da vitrine | Chat da loja usa o mesmo transporte Gemini dos outros contextos (`storefront_shopper`). Classifica fala livre, responde dúvida só com cadastro da loja, cotação de bairro e carrinho pelos serviços atuais. Sem Gemini, as regras antigas continuam. | Suíte Feature do chat e do agente; isolamento previsto em `tests/Tenancy`. [Plano 4a](plans/2026-11-30-agente-vitrine-carrinho.md) |
| Release 4b — Vitrine e central | Configurações da loja (nome, contato, horário, logo), banners no painel, vitrine com sacola/PDP e hero por banner ou cor. Home da Central com planos editáveis e caminho para ser cliente. | Feature da vitrine/home; isolamento de nome, telefone e banner entre lojas na suíte Tenancy. [Plano 4b](plans/2026-11-30-vitrine-configuracao-central.md) |

## Pendências de produção

- Revisar os avisos do Composer nas dependências de produção e aplicar as atualizações compatíveis. A auditoria realizada na Release 1 apontou 86 avisos em 22 pacotes que o projeto já usava.
- Preparar o ambiente central com banco separado, DNS e TLS dos subdomínios, envio de e-mail, armazenamento dos tenants e worker supervisionado. Criar a conta de administração central.
- Ensaiar a adoção da loja real a partir de uma cópia atualizada do banco e dos arquivos. Conferir restauração do backup, permissões, estoque, vendas, recibos e links antigos. Na virada, pausar as escritas na operação original e adotar a loja conforme o guia.
- Aplicar o pós-deploy no ambiente que receberá as lojas piloto e validar ali a credencial Gemini, as cotas e a cobrança do projeto previsto para operação. A homologação técnica da vitrine e do Assistente já passou em ambiente MySQL isolado. [Procedimento de implantação](MOTOR-CENTRAL-VENDIX.md)

## Piloto da Release 3

O `PilotStoresSeeder` prepara as duas lojas com tema padrão e dados fictícios distintos. A suíte de tenancy verifica a criação e a reexecução do seeder. Em homologação, rode o seeder, informe os e-mails no terminal e envie os convites pela Central. Compare as respostas com as telas, teste com operadores que tenham permissões distintas e meça latência, carga das consultas e consumo com perguntas reais antes de ampliar o acesso. [Preparação das lojas piloto](MOTOR-CENTRAL-VENDIX.md#preparar-as-duas-lojas-em-homologação)
