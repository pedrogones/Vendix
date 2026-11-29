# Vendix — entregas e pendências

Atualizado em 29/11/2026.

## Entregue

| Área | O que está no código | Verificação |
|---|---|---|
| Vendas, estoque e caixa | PDV, baixa e devolução de estoque, recebimentos e estornos, fechamento de caixa, troca e devolução parcial. Relatórios usam as datas de confirmação, recebimento e estorno para cada indicador. | Suíte de regressão com 80 testes. A suíte dedicada de concorrência passou em MySQL 8.4.13 com 6 testes na validação da atualização da operação. |
| Pedidos e entregas | Pedido pelo chat com retirada ou cotação de frete por bairro, fila de atendimento, pagamento, cancelamento e acompanhamento pelo cliente. | 14 testes de pedidos, entregas e caixa no MySQL 8.4.13. Atualização de uma instalação simulada preservou dados e permissões e passou na reexecução. |
| Release 1 — Motor Central Vendix | Painel central, provisionamento de lojas e convites, suspensão e reativação. Banco MySQL próprio por loja, com escopo por subdomínio em rotas, sessões, cache, filas, arquivos e permissões. Comando de adoção para a instalação existente. | Adoção de uma loja simulada e criação de outra pelo painel no MySQL 8.4.13. Pós-deploy executado nas duas lojas. [Guia de implantação](MOTOR-CENTRAL-VENDIX.md) |
| Release 2 — Personalização da vitrine | Editor visual manual e por conversa, prévia desktop e celular, rascunho, publicação e restauração com histórico por loja. O assistente usa Gemini 3.5 Flash-Lite com resposta estruturada. | Integração em duas lojas no MySQL 8.4.13 com 142 asserções, usando respostas simuladas do Gemini. Build e 80 testes de regressão aprovados. |

## Pendências de produção

- Revisar os avisos do Composer nas dependências de produção e aplicar as atualizações compatíveis. A auditoria realizada na Release 1 apontou 86 avisos em 22 pacotes que o projeto já usava.
- Preparar o ambiente central com banco separado, DNS e TLS dos subdomínios, envio de e-mail, armazenamento dos tenants e worker supervisionado. Criar a conta de administração central.
- Ensaiar a adoção da loja real a partir de uma cópia atualizada do banco e dos arquivos. Conferir restauração do backup, permissões, estoque, vendas, recibos e links antigos. Na virada, pausar as escritas na operação original e adotar a loja conforme o guia.
- Aplicar o pós-deploy das lojas. Habilitar o Gemini para a personalização e confirmar uma conversa real na homologação com a credencial de produção pretendida. A operação real ainda precisa ser ativada. [Procedimento de implantação](MOTOR-CENTRAL-VENDIX.md)

## Próxima implementação

A Release 3 é o **Assistente do lojista**, com ajuda sobre os recursos do Vendix e consultas autorizadas da própria loja. O plano detalha as primeiras consultas, a arquitetura e os critérios de aceitação. [Plano da Release 3](plans/2026-11-29-release-3-assistente-lojista.md)
