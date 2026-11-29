<?php

namespace App\Services\Cash;

use App\Models\CashMovement;
use App\Models\CashSession;
use App\Services\Products\ProductPricingService;
use App\Services\Reports\SalesActivityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CashSessionService
{
    public function currentOpen(bool $lockForUpdate = false): ?CashSession
    {
        return CashSession::query()
            ->where('status', CashSession::STATUS_OPEN)
            ->orderByDesc('opened_at')
            ->orderByDesc('id')
            ->when($lockForUpdate, fn ($query) => $query->lockForUpdate())
            ->first();
    }

    public function requireOpen(): CashSession
    {
        $session = $this->currentOpen();
        if (! $session) {
            throw new \DomainException('Abra o caixa antes de continuar.');
        }

        return $session;
    }

    public function open(float|string $openingAmount, ?string $notes = null): CashSession
    {
        Gate::authorize('open-cash');
        $pricing = app(ProductPricingService::class);
        $openingCents = $pricing->cents($openingAmount);
        if ($openingCents < 0) {
            throw new \DomainException('Saldo inicial inválido.');
        }
        $notes = $this->normalizeNotes($notes);

        return DB::transaction(function () use ($openingCents, $notes): CashSession {
            CashSession::query()->where('status', CashSession::STATUS_OPEN)->lockForUpdate()->get();
            if ($this->currentOpen()) {
                throw new \DomainException('Já existe um caixa aberto. Feche-o antes de abrir outro.');
            }

            return CashSession::query()->create([
                'status' => CashSession::STATUS_OPEN,
                'opening_amount' => $openingCents / 100,
                'opened_by' => auth()->id(),
                'opened_at' => now(),
                'opening_notes' => $notes,
            ]);
        }, 3);
    }

    public function addMovement(CashSession $session, string $type, float|string $amount, string $reason): CashMovement
    {
        Gate::authorize('manage-cash-movements');
        if (! in_array($type, [CashMovement::TYPE_IN, CashMovement::TYPE_OUT], true)) {
            throw new \DomainException('Tipo de movimento de caixa inválido.');
        }
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 255) {
            throw new \DomainException('Informe o motivo (até 255 caracteres).');
        }
        $pricing = app(ProductPricingService::class);
        $amountCents = $pricing->cents($amount);
        if ($amountCents <= 0) {
            throw new \DomainException('Valor do movimento deve ser maior que zero.');
        }

        return DB::transaction(function () use ($session, $type, $amountCents, $reason): CashMovement {
            $locked = CashSession::query()->lockForUpdate()->findOrFail($session->id);
            if (! $locked->isOpen()) {
                throw new \DomainException('Só é possível movimentar um caixa aberto.');
            }

            return CashMovement::query()->create([
                'cash_session_id' => $locked->id,
                'type' => $type,
                'amount' => $amountCents / 100,
                'reason' => $reason,
                'recorded_by' => auth()->id(),
            ]);
        }, 3);
    }

    public function expectedCash(CashSession $session): float
    {
        return $this->physicalTotals($session)['expected_cash'];
    }

    public function close(CashSession $session, float|string $countedCash, ?string $notes = null): CashSession
    {
        Gate::authorize('close-cash');
        $pricing = app(ProductPricingService::class);
        $countedCents = $pricing->cents($countedCash);
        if ($countedCents < 0) {
            throw new \DomainException('Valor contado inválido.');
        }
        $notes = $this->normalizeNotes($notes);

        return DB::transaction(function () use ($session, $countedCents, $notes, $pricing): CashSession {
            $locked = CashSession::query()->lockForUpdate()->findOrFail($session->id);
            if (! $locked->isOpen()) {
                throw new \DomainException('Este caixa já está fechado.');
            }
            $expectedCents = $pricing->cents($this->expectedCash($locked));
            $locked->forceFill([
                'status' => CashSession::STATUS_CLOSED,
                'expected_cash' => $expectedCents / 100,
                'counted_cash' => $countedCents / 100,
                'difference' => ($countedCents - $expectedCents) / 100,
                'closed_by' => auth()->id(),
                'closed_at' => now(),
                'closing_notes' => $notes,
            ])->save();

            return $locked->refresh();
        }, 3);
    }

    public function summary(CashSession $session): array
    {
        return [
            ...$this->physicalTotals($session),
            'counted_cash' => $session->counted_cash !== null ? (float) $session->counted_cash : null,
            'difference' => $session->difference !== null ? (float) $session->difference : null,
            'status' => $session->status,
        ];
    }

    private function physicalTotals(CashSession $session): array
    {
        $activity = app(SalesActivityService::class);
        $payments = $activity->paymentTotals(
            $activity->payments()->where('cash_session_id', $session->id)->where('method', 'cash')
        );
        $movements = $session->movements()->get(['type', 'amount']);
        $supply = (float) $movements->where('type', CashMovement::TYPE_IN)->sum('amount');
        $withdraw = (float) $movements->where('type', CashMovement::TYPE_OUT)->sum('amount');

        return [
            'opening_amount' => (float) $session->opening_amount,
            'cash_payments' => $payments['received'],
            'cash_refunds' => $payments['refunded'],
            'supply' => $supply,
            'withdraw' => $withdraw,
            'expected_cash' => round((float) $session->opening_amount + $payments['net'] + $supply - $withdraw, 2),
        ];
    }

    private function normalizeNotes(?string $notes): ?string
    {
        $notes = trim((string) $notes);
        if ($notes === '') {
            return null;
        }
        if (mb_strlen($notes) > 255) {
            throw new \DomainException('Observação deve ter até 255 caracteres.');
        }

        return $notes;
    }
}
