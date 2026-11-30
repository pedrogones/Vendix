<?php

namespace App\Services\StoreAssistant;

use App\Services\Ai\GeminiStructuredClient;
use UnexpectedValueException;

class StoreQuestionClassifier
{
    private const WORDS =
        'a agora ao as com como da das de desde do dos e em eu faz fazer foi foram gostaria ha informe ja mais me meu meus minha minhas '
        .'nesse nesta neste nos o os para pode posso precisa quais qual quando quantas quanto quantos que quero saber se sem sobre tem temos tenho todas total totais usar ver visualizar voce '
        .'alerta alertas baixa baixas baixo baixos estoque esgotado esgotados falta faltando inventario itens lista listar minimo minimos produto produtos quantidade quantidades reposicao repor ruptura saldo unidades '
        .'abrir abro aberto abertura balcao caixa dinheiro esta fechada fechado fechamento fechar fecho hora horario iniciar lancamento movimentacao movimento movimentos sangria suprimento turno '
        .'atender atendimento atrasado atrasados cancelado cancelados cancelar chat entrega entregas fila pedido pedidos pendencia pendencias pendente pendentes preparando preparo pronto prontos retirada status '
        .'estornar estorno estornos faturamento filtrar liquido pagamentos pagar pago pagos pix recebido recebemos receber recebi recebidos recebimento recebimentos receita relatorio relatorios resumo valor valores vendas vendi vendido '
        .'data dia dias hoje ontem periodo recorte semana sete trinta ultimas ultimos 7 30 '
        .'alterar central consultar editar loja lojas mudar outra outro painel pdv vendix';

    public function __construct(private GeminiStructuredClient $gemini) {}

    public function configured(): bool
    {
        return $this->apiKey() !== '';
    }

    /** @return array{AssistantIntent, ?ReceiptPeriod} */
    public function classify(string $question, ?ReceiptPeriod $explicitPeriod, bool $awaitingPeriod): array
    {
        $instruction = <<<'TEXT'
Classifique a pergunta do lojista do Vendix. A pergunta contém somente vocabulário operacional selecionado pelo aplicativo.
low_stock, chat_queue, cash_status e receipts são consultas de leitura. Use as intenções help para perguntas sobre como operar as telas.
Use unsupported para solicitações de alteração, acesso a outra loja ou temas fora do Vendix. Use clarify se a intenção não for clara.
Use receipts para respostas sobre período quando awaiting_receipts_period for verdadeiro. Em receipts, copie explicit_period para period. Nas demais intenções, devolva period nulo.
Retorne somente o objeto definido no esquema. O aplicativo executa as consultas e prepara a resposta.
TEXT;

        preg_match_all('/[a-z]+|\d+/', $question, $matches);
        $words = array_intersect($matches[0], explode(' ', self::WORDS));

        if ($words === []) {
            return [AssistantIntent::Clarify, null];
        }

        $answer = $this->gemini->generate(
            $this->apiKey(),
            (string) config('services.store_assistant.model'),
            $instruction,
            ['question' => implode(' ', $words), 'explicit_period' => $explicitPeriod?->value, 'awaiting_receipts_period' => $awaitingPeriod],
            [
                'type' => 'object',
                'properties' => [
                    'intent' => ['type' => 'string', 'enum' => array_column(AssistantIntent::cases(), 'value')],
                    'period' => ['type' => ['string', 'null'], 'enum' => [...array_column(ReceiptPeriod::cases(), 'value'), null]],
                ],
                'required' => ['intent', 'period'],
                'additionalProperties' => false,
            ],
            maxTokens: 480,
        );

        $intent = is_string($answer['intent'] ?? null) ? AssistantIntent::tryFrom($answer['intent']) : null;
        $period = $answer['period'] ?? null;
        $parsedPeriod = is_string($period) ? ReceiptPeriod::tryFrom($period) : null;

        if ($intent === null || count($answer) !== 2 || ! array_key_exists('period', $answer)
            || ($period !== null && ($parsedPeriod === null || $intent !== AssistantIntent::Receipts))) {
            throw new UnexpectedValueException('A classificação do assistente é inválida.');
        }

        return [$intent, $parsedPeriod === $explicitPeriod ? $parsedPeriod : null];
    }

    private function apiKey(): string
    {
        return trim((string) (config('services.store_assistant.api_key') ?: config('services.gemini.api_key')));
    }
}
