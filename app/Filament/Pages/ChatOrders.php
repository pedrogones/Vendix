<?php

namespace App\Filament\Pages;

use App\Models\Sale;
use App\Models\SalePayment;
use App\Services\Sales\RecordSalePaymentService;
use App\Services\Stocks\CancelSaleService;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

class ChatOrders extends Page
{
    protected static ?string $title = 'Pedidos do chat';

    protected static ?string $navigationLabel = 'Pedidos do chat';

    protected static string|null|\BackedEnum $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|null|\UnitEnum $navigationGroup = 'Vendas';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'pedidos-chat';

    protected string $view = 'filament.pages.chat-orders';

    public string $filter = 'open';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view-chat-orders') ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    /**
     * @return list<Sale>
     */
    public function getOrdersProperty(): array
    {
        $query = Sale::query()->chatOrders()
            ->with(['items.product'])
            ->orderByDesc('needs_human_help')
            ->orderByDesc('id');

        if ($this->filter === 'help') {
            $query->where('status', 'confirmed')->where('needs_human_help', true);
        } elseif ($this->filter === 'open') {
            $query->where('status', 'confirmed')
                ->whereNotIn('fulfillment_status', [Sale::FULFILLMENT_COMPLETED, Sale::FULFILLMENT_CANCELED]);
        }

        return $query->limit(50)->get()->all();
    }

    public function setFilter(string $filter): void
    {
        if (! in_array($filter, ['open', 'help', 'all'], true)) {
            return;
        }
        $this->filter = $filter;
    }

    public function advanceStatus(int $saleId): void
    {
        $this->authorizeManage();
        $sale = $this->findChatSale($saleId);
        $next = match ($sale->fulfillment_status) {
            Sale::FULFILLMENT_RECEIVED => Sale::FULFILLMENT_PREPARING,
            Sale::FULFILLMENT_PREPARING => Sale::FULFILLMENT_READY,
            Sale::FULFILLMENT_READY => Sale::FULFILLMENT_COMPLETED,
            default => null,
        };
        if ($next === null) {
            Notification::make()->title('Este pedido não pode avançar a partir do status atual.')->warning()->send();

            return;
        }
        try {
            $sale->updateFulfillment(['fulfillment_status' => $next]);
        } catch (DomainException $exception) {
            Notification::make()->title($exception->getMessage())->warning()->send();

            return;
        }

        Notification::make()->title('Status atualizado para '.Sale::FULFILLMENT_STATUS_LABELS[$next].'.')->success()->send();
    }

    public function recordPaymentAction(): Action
    {
        return Action::make('recordPayment')
            ->label('Registrar pagamento')
            ->modalDescription(function (array $arguments): string {
                $sale = $this->findChatSale((int) ($arguments['saleId'] ?? 0));

                return 'Valor do pedido '.$sale->orderNumber().' · R$ '.number_format((float) $sale->total, 2, ',', '.');
            })
            ->modalSubmitActionLabel('Registrar pagamento')
            ->schema([
                Select::make('method')
                    ->label('Meio de pagamento')
                    ->options(SalePayment::METHOD_LABELS)
                    ->in(SalePayment::METHODS)
                    ->required()
                    ->live(),
                TextInput::make('amount_tendered')
                    ->label('Valor recebido em dinheiro')
                    ->prefix('R$')
                    ->numeric()
                    ->minValue(0)
                    ->step(0.01)
                    ->placeholder('Valor exato do pedido')
                    ->visible(fn (Get $get): bool => $get('method') === 'cash'),
            ])
            ->action(function (Action $action, array $arguments, array $data): void {
                $this->authorizeManage();
                $sale = $this->findChatSale((int) ($arguments['saleId'] ?? 0));
                $payment = ['method' => $data['method'], 'amount' => $sale->total];

                if ($data['method'] === 'cash' && filled($data['amount_tendered'] ?? null)) {
                    $payment['amount_tendered'] = $data['amount_tendered'];
                }

                try {
                    app(RecordSalePaymentService::class)->record($sale, [$payment]);
                } catch (DomainException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();
                    $action->halt();
                }

                Notification::make()->title('Pagamento registrado.')->success()->send();
            });
    }

    public function cancelOrderAction(): Action
    {
        return Action::make('cancelOrder')
            ->label('Cancelar pedido')
            ->color('danger')
            ->modalDescription('O cancelamento devolve o estoque e registra o estorno dos valores recebidos.')
            ->modalSubmitActionLabel('Cancelar pedido')
            ->schema([
                Textarea::make('reason')->label('Motivo do cancelamento')->required()->maxLength(255),
            ])
            ->action(function (Action $action, array $arguments, array $data): void {
                $this->authorizeManage();
                $sale = $this->findChatSale((int) ($arguments['saleId'] ?? 0));

                try {
                    app(CancelSaleService::class)->cancel($sale, trim($data['reason']));
                } catch (DomainException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();
                    $action->halt();
                }

                Notification::make()->title('Pedido cancelado. Estoque devolvido.')->success()->send();
            });
    }

    public function clearHumanHelp(int $saleId): void
    {
        $this->authorizeManage();
        $sale = $this->findChatSale($saleId);
        abort_unless($sale->status === 'confirmed', 404);

        $sale->updateFulfillment([
            'needs_human_help' => false,
            'human_help_note' => null,
        ]);
        Notification::make()->title('Pedido removido da fila de atendimento humano.')->success()->send();
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()?->can(['view-chat-orders', 'manage-chat-orders']), 403);
    }

    private function findChatSale(int $saleId): Sale
    {
        return Sale::query()->chatOrders()->findOrFail($saleId);
    }
}
