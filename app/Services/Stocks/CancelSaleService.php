<?php

namespace App\Services\Stocks;

use App\Models\Product;
use App\Models\Sale;
use App\Services\Sales\RecordSalePaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CancelSaleService
{
    public function cancel(Sale $sale, string $reason): void
    {
        Gate::authorize('cancel-sales');
        if (trim($reason) === '' || mb_strlen($reason) > 255) {
            throw new \DomainException('Informe o motivo do cancelamento (até 255 caracteres).');
        }
        DB::transaction(function () use ($sale, $reason): void {
            $locked = Sale::query()->lockForUpdate()->with(['items', 'returns.items', 'exchanges.items'])->findOrFail($sale->id);
            if ($locked->status !== 'confirmed') {
                throw new \DomainException('Apenas vendas confirmadas podem ser canceladas.');
            }
            if ($locked->payment_status === Sale::PAYMENT_PAID) {
                app(RecordSalePaymentService::class)->refundAll($locked);
            }
            $stockToRestore = [];
            foreach ($locked->items as $item) {
                $remaining = $locked->remainingQuantityForItem($item);
                if ($remaining > 0) {
                    $stockToRestore[$item->product_id] = ($stockToRestore[$item->product_id] ?? 0) + $remaining;
                }
            }
            foreach ($locked->exchanges as $exchange) {
                foreach ($exchange->items as $item) {
                    $stockToRestore[$item->product_id] = ($stockToRestore[$item->product_id] ?? 0) + $item->quantity;
                }
            }

            ksort($stockToRestore);
            foreach ($stockToRestore as $productId => $quantity) {
                $product = Product::query()->lockForUpdate()->find($productId);
                if (! $product) {
                    throw new \DomainException('Produto da venda não encontrado para devolução.');
                }
                app(StockService::class)->in($product, $quantity, 'return', $locked, mb_substr('Cancelamento: '.$reason, 0, 255));
            }
            $locked->refresh();
            $locked->transitionTo('canceled', [
                'cancellation_reason' => $reason,
                'canceled_by' => auth()->id(),
                'canceled_at' => now(),
            ]);
        }, 3);
        $sale->refresh();
    }
}
