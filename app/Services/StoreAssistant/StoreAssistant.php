<?php

namespace App\Services\StoreAssistant;

use App\Filament\Pages\CashRegister;
use App\Filament\Pages\ChatOrders;
use App\Filament\Pages\SalesReport;
use App\Filament\Pages\StockAlerts;
use App\Models\Product;
use App\Models\Sale;
use App\Services\Cash\CashSessionService;
use App\Services\Reports\SalesActivityService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;
use UnexpectedValueException;

class StoreAssistant
{
    public const PERMISSION = 'use-store-assistant';

    public const SHORTCUTS = [
        'close_cash_help' => 'Como fecho o caixa?',
        'low_stock' => 'Quais produtos estão com estoque baixo?',
        'chat_queue' => 'Tenho pedidos do chat para atender?',
        'cash_status' => 'O caixa está aberto?',
        'receipts' => 'Quanto recebi hoje?',
    ];

    public function __construct(
        private StoreQuestionClassifier $classifier,
        private SalesActivityService $activity,
        private CashSessionService $cash,
    ) {}

    public static function canAccess(): bool
    {
        if (! tenancy()->initialized || ! auth()->user()?->can(self::PERMISSION)) {
            return false;
        }

        $stores = config('services.store_assistant.stores', []);

        return $stores === [] || in_array(tenant('slug'), $stores, true);
    }

    public function ask(string $question, bool $awaitingPeriod): array
    {
        abort_unless(self::canAccess(), 403);
        $started = hrtime(true);

        $reserved = $this->reserveRequest();
        $normalized = trim(preg_replace('/\s+/', ' ', Str::ascii(Str::lower($question))) ?? '');
        if (preg_match('/(?:\S+@\S+|https?:\/\/|(?:\d[\s().+-]*){8,}|\b(?:cpf|cnpj|senha|token|credencial|endereco|logradouro|chave pix|chave api)\b)/', $normalized)) {
            return $this->logged($started, 'chat', $this->message('Faça a pergunta usando apenas os dados da operação, sem informar contatos, documentos ou credenciais.', status: 'private_input'));
        }

        if (! $reserved) {
            return $this->logged($started, 'chat', $this->message('O limite de consultas foi atingido. Aguarde um minuto e tente novamente.', status: 'limited'));
        }

        if (preg_match('/^(?:por favor[,\s]+)?(?:abra|feche|reponha|mude|altere|cancele|exclua|publique|zere|execute)\b|\b(?:outra loja|outras lojas|outro tenant|todas as lojas)\b/', $normalized)) {
            return $this->logged($started, 'chat', $this->answer(AssistantIntent::Unsupported), AssistantIntent::Unsupported);
        }

        $explicitPeriod = ReceiptPeriod::fromQuestion($normalized);
        try {
            $intent = $this->classifier->classify($normalized, $explicitPeriod, $awaitingPeriod);
        } catch (UnexpectedValueException) {
            return $this->logged($started, 'chat', $this->message('Não consegui interpretar a resposta do assistente. Reformule a pergunta ou use um atalho.', status: 'invalid_reply'));
        } catch (ConnectionException|RuntimeException) {
            return $this->logged($started, 'chat', $this->message('O chat está indisponível no momento. Os atalhos continuam disponíveis.', status: 'provider_unavailable'));
        }

        $reply = $this->answer($intent, $explicitPeriod);
        if ($intent === AssistantIntent::Clarify) {
            $reply['text'] = $this->classifier->explain($question);
        }

        return $this->logged($started, 'chat', $reply, $intent);
    }

    public function shortcut(string $key): array
    {
        abort_unless(self::canAccess(), 403);
        abort_unless(array_key_exists($key, self::SHORTCUTS), 404);
        $started = hrtime(true);
        $intent = AssistantIntent::from($key);

        if (! $this->reserveRequest()) {
            return $this->logged($started, 'shortcut', $this->message('O limite de consultas foi atingido. Aguarde um minuto e tente novamente.', status: 'limited'));
        }

        return $this->logged($started, 'shortcut', $this->answer($intent, ReceiptPeriod::Today), $intent);
    }

    public static function visibleHistoryReply(array $reply): array
    {
        $page = $reply['page'];
        $canOpenPage = $page && $page::canAccess();
        if ($reply['requiresPageAccess'] && ! $canOpenPage) {
            $reply['text'] = 'Esta resposta exige acesso à tela consultada.';
            $reply['awaitingPeriod'] = false;
        }

        $reply['url'] = $canOpenPage && filled($reply['label']) ? $page::getUrl(isAbsolute: false, panel: 'admin') : null;

        return $reply;
    }

    private function answer(AssistantIntent $intent, ?ReceiptPeriod $period = null): array
    {
        return match ($intent) {
            AssistantIntent::LowStock => StockAlerts::canAccess() ? $this->lowStock() : $this->denied('Alertas de estoque'),
            AssistantIntent::ChatQueue => ChatOrders::canAccess() ? $this->chatQueue() : $this->denied('Pedidos do chat'),
            AssistantIntent::CashStatus => CashRegister::canAccess() ? $this->cashStatus() : $this->denied('Caixa'),
            AssistantIntent::Receipts => SalesReport::canAccess() ? $this->receipts($period) : $this->denied('Relatório de vendas'),
            AssistantIntent::CloseCashHelp => $this->message(
                'Abra a página Caixa, revise os recebimentos em dinheiro, os estornos, as entradas e as sangrias. Conte o dinheiro físico, informe o valor contado e confirme o fechamento. A confirmação exige permissão para fechar o caixa.',
                CashRegister::class, 'Ver caixa',
            ),
            AssistantIntent::OpenCashHelp => $this->message(
                'Na página Caixa, informe o valor inicial em dinheiro e confirme a abertura. A abertura exige permissão e fica disponível quando a loja está sem caixa aberto.',
                CashRegister::class, 'Ver caixa',
            ),
            AssistantIntent::StockHelp => $this->message(
                'Em Alertas de estoque, consulte os produtos ativos no mínimo ou abaixo dele. A coluna Estoque mostra o saldo atual, e Mínimo mostra o limite cadastrado para o produto.',
                StockAlerts::class, 'Abrir alertas de estoque',
            ),
            AssistantIntent::OrdersHelp => $this->message(
                'Em Pedidos do chat, abra a fila Em aberto. Confira o pedido e avance a etapa quando o preparo ou a entrega estiverem prontos. As ações de atendimento e pagamento dependem das permissões da conta.',
                ChatOrders::class, 'Abrir pedidos do chat',
            ),
            AssistantIntent::SalesHelp => $this->message(
                'No Relatório de vendas, selecione o período. O relatório separa vendas confirmadas dos recebimentos e estornos lançados no intervalo.',
                SalesReport::class, 'Abrir relatório de vendas',
            ),
            AssistantIntent::Clarify => $this->message('Não entendi o que você quis dizer. Talvez esteja fora do que eu cubro: estoque, pedidos do chat, caixa e recebimentos.', status: 'clarifying'),
            AssistantIntent::Unsupported => $this->message('O assistente responde sobre a operação desta loja. Para executar alterações, use as telas do Vendix com uma conta autorizada.', status: 'outside_scope'),
        };
    }

    private function lowStock(): array
    {
        $query = Product::query()->lowStock();
        $count = (clone $query)->count();
        $lines = ["$count produto(s) ativo(s) com saldo no mínimo ou abaixo dele."];

        foreach ($query->orderBy('stock')->orderBy('id')->limit(10)->get(['name', 'stock', 'min_stock']) as $product) {
            $status = $product->stock <= 0 ? ' · esgotado' : '';
            $lines[] = "{$product->name} · saldo {$product->stock} · mínimo {$product->min_stock}$status";
        }

        return $this->message(implode("\n", $lines), StockAlerts::class, 'Abrir alertas de estoque', requiresPageAccess: true);
    }

    private function chatQueue(): array
    {
        $counts = Sale::query()->chatOrders()->openChatFulfillment()
            ->selectRaw('fulfillment_status, COUNT(*) AS total')->groupBy('fulfillment_status')->pluck('total', 'fulfillment_status');
        $lines = [$counts->sum().' pedido(s) do chat em aberto.'];

        foreach ($counts as $status => $count) {
            $lines[] = (Sale::FULFILLMENT_STATUS_LABELS[$status] ?? 'Sem situação definida')." · $count";
        }

        return $this->message(implode("\n", $lines), ChatOrders::class, 'Abrir pedidos do chat', requiresPageAccess: true);
    }

    private function cashStatus(): array
    {
        $current = $this->cash->currentOpen();
        if (! $current) {
            return $this->message('A loja está sem caixa aberto no momento.', CashRegister::class, 'Ver caixa', requiresPageAccess: true);
        }

        $summary = $this->cash->summary($current);
        $date = $current->opened_at->setTimezone(config('app.business_timezone'))->format('d/m/Y H:i');

        return $this->message("Caixa aberto desde $date.\nAbertura · ".$this->money($summary['opening_amount'])
            ."\nSaldo esperado em dinheiro · ".$this->money($summary['expected_cash']), CashRegister::class, 'Ver caixa', requiresPageAccess: true);
    }

    private function receipts(?ReceiptPeriod $period): array
    {
        if ($period === null) {
            return $this->message('Qual período você quer consultar? Escolha hoje, ontem, últimos 7 dias ou últimos 30 dias.',
                SalesReport::class, awaitingPeriod: true, status: 'clarifying', requiresPageAccess: true);
        }

        [$start, $end] = $period->dates($this->activity->today());
        $totals = $this->activity->paymentTotals($this->activity->payments($start, $end));
        $range = $start->format('d/m/Y').' a '.$end->format('d/m/Y').' ('.$start->timezoneName.')';

        return $this->message("$range\nRecebido · ".$this->money($totals['received'])."\nEstornado · ".$this->money($totals['refunded'])
            ."\nLíquido · ".$this->money($totals['net']), SalesReport::class, 'Abrir relatório de vendas', requiresPageAccess: true);
    }

    private function denied(string $area): array
    {
        return $this->message("Sua conta precisa de acesso a $area para consultar esses dados.", status: 'denied');
    }

    private function message(
        string $text,
        ?string $page = null,
        ?string $label = null,
        bool $awaitingPeriod = false,
        string $status = 'answered',
        bool $requiresPageAccess = false,
    ): array {
        return [
            'text' => $text,
            'page' => $page,
            'label' => $label,
            'awaitingPeriod' => $awaitingPeriod,
            'status' => $status,
            'requiresPageAccess' => $requiresPageAccess,
        ];
    }

    private function money(float $value): string
    {
        return 'R$ '.number_format($value, 2, ',', '.');
    }

    private function reserveRequest(): bool
    {
        $storeKey = 'store-assistant:'.tenant('id');
        $userKey = $storeKey.':'.auth()->id();

        try {
            return Cache::lock($storeKey.':quota', 5)->block(2, function () use ($storeKey, $userKey): bool {
                if (RateLimiter::tooManyAttempts($userKey, 12) || RateLimiter::tooManyAttempts($storeKey, 36)) {
                    return false;
                }

                RateLimiter::hit($userKey, 60);
                RateLimiter::hit($storeKey, 60);

                return true;
            });
        } catch (LockTimeoutException) {
            return false;
        }
    }

    private function logged(int $started, string $channel, array $reply, ?AssistantIntent $intent = null): array
    {
        Log::info('store_assistant.request', [
            'store_id' => tenant('id'),
            'channel' => $channel,
            'intent' => $intent?->value,
            'status' => $reply['status'],
            'duration_ms' => (int) ((hrtime(true) - $started) / 1_000_000),
        ]);

        return $reply;
    }
}
