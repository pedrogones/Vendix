<?php

namespace App\Services\StoreAssistant;

use App\Services\Ai\AgentContext;
use App\Services\Ai\GeminiAgent;
use Throwable;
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

    public function __construct(private GeminiAgent $gemini) {}

    public function configured(): bool
    {
        return $this->gemini->configured(AgentContext::StoreOperator);
    }

    public function classify(string $question, ?ReceiptPeriod $explicitPeriod, bool $awaitingPeriod): AssistantIntent
    {
        $instruction = <<<'TEXT'
Classifique a pergunta do lojista do Vendix. A pergunta contém somente vocabulário operacional selecionado pelo aplicativo.
low_stock, chat_queue, cash_status e receipts são consultas de leitura. Use as intenções help para perguntas sobre como operar as telas.
Use unsupported para solicitações de alteração, acesso a outra loja ou temas fora do Vendix. Use clarify se a intenção não for clara.
Use receipts para respostas sobre período quando awaiting_receipts_period for verdadeiro.
Retorne apenas a intenção no objeto do esquema. O aplicativo determina o período, executa as consultas e prepara a resposta.
TEXT;

        preg_match_all('/[a-z]+|\d+/', $question, $matches);
        $words = array_intersect($matches[0], explode(' ', self::WORDS));

        if ($words === []) {
            return AssistantIntent::Clarify;
        }

        $answer = $this->gemini->generate(
            AgentContext::StoreOperator,
            $instruction,
            ['question' => implode(' ', $words), 'explicit_period' => $explicitPeriod?->value, 'awaiting_receipts_period' => $awaitingPeriod],
            [
                'type' => 'object',
                'properties' => [
                    'intent' => ['type' => 'string', 'enum' => array_column(AssistantIntent::cases(), 'value')],
                ],
                'required' => ['intent'],
                'additionalProperties' => false,
            ],
            480,
        );

        $intent = is_string($answer['intent'] ?? null) ? AssistantIntent::tryFrom($answer['intent']) : null;
        if ($intent === null || count($answer) !== 1) {
            throw new UnexpectedValueException('A classificação do assistente é inválida.');
        }

        return $intent;
    }

    public function explain(string $question): string
    {
        $fallback = 'Não entendi o que você quis dizer. Talvez esteja fora do que eu cubro: estoque, pedidos do chat, caixa e recebimentos.';
        if (! $this->configured()) {
            return $fallback;
        }

        try {
            $answer = $this->gemini->generate(
                AgentContext::StoreOperator,
                'A pergunta do lojista não coube em estoque, pedidos do chat, caixa ou recebimentos. Responda em uma frase curta, em português. Diga que não entendeu o que ele quis dizer e que talvez esteja fora do que você cobre. Cite esses quatro assuntos. Não invente número, pedido ou saldo.',
                ['question' => mb_substr(trim($question), 0, 400)],
                [
                    'type' => 'object',
                    'properties' => [
                        'reply' => ['type' => 'string'],
                    ],
                    'required' => ['reply'],
                    'additionalProperties' => false,
                ],
                180,
            );
        } catch (Throwable) {
            return $fallback;
        }

        $reply = trim((string) ($answer['reply'] ?? ''));

        return $reply !== '' ? mb_substr($reply, 0, 280) : $fallback;
    }
}
