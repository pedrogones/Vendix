<?php

namespace App\Tenancy;

use App\Jobs\PrepareStore;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\Looping;
use Illuminate\Queue\TimeoutExceededException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class CentralQueueHealth
{
    private const HEARTBEAT = 'vendix:central:store-queue:heartbeat';

    private const LAST_COMPLETION = 'vendix:central:store-queue:last-completion';

    private int $lastHeartbeat = 0;

    public function looping(Looping $event): void
    {
        if ($event->connectionName === 'database' && in_array($this->queueName(), array_map('trim', explode(',', $event->queue)), true)) {
            $this->recordHeartbeat();
        }
    }

    public function starting(JobProcessing $event): void
    {
        if ($event->connectionName === 'database' && $event->job->getQueue() === $this->queueName()) {
            $this->recordHeartbeat();
        }
    }

    public function finished(JobProcessed $event): void
    {
        if ($event->connectionName === 'database' && $event->job->getQueue() === $this->queueName()) {
            $completed = ! $event->job->hasFailed()
                && ! $event->job->isReleased()
                && data_get($event->job->payload(), 'displayName') === PrepareStore::class;

            $this->recordHeartbeat($completed);
        }
    }

    public function snapshot(): ?array
    {
        try {
            $queue = Queue::connection('database');
            $name = $this->queueName();
            $cache = Cache::store('database');
            $lastSeen = $cache->get(self::HEARTBEAT);

            return [
                'name' => $name,
                'last_seen' => $lastSeen,
                'recent_signal' => $lastSeen !== null && now()->timestamp - (int) $lastSeen <= 180,
                'last_completion' => $cache->get(self::LAST_COMPLETION),
                'pending' => $queue->pendingSize($name),
                'reserved' => $queue->reservedSize($name),
                'delayed' => $queue->delayedSize($name),
                'failures' => $this->recentFailures(),
            ];
        } catch (QueryException) {
            return null;
        }
    }

    private function recordHeartbeat(bool $completed = false): void
    {
        $time = now()->timestamp;

        if (! $completed && $time - $this->lastHeartbeat < 15) {
            return;
        }

        $this->lastHeartbeat = $time;
        $values = [self::HEARTBEAT => $time];

        if ($completed) {
            $values[self::LAST_COMPLETION] = $time;
        }

        try {
            Cache::store('database')->putMany($values);
        } catch (QueryException) {
            // A fila deve continuar processando quando o armazenamento do monitor falhar.
        }
    }

    private function recentFailures(): ?array
    {
        if (! in_array(config('queue.failed.driver'), ['database', 'database-uuids'], true)) {
            return null;
        }

        try {
            $database = DB::connection(config('queue.failed.database'));
            $table = (string) config('queue.failed.table', 'failed_jobs');

            return $database->table($table)
                ->where('connection', 'database')
                ->where('queue', $this->queueName())
                ->where('payload->displayName', PrepareStore::class)
                ->latest('failed_at')
                ->orderByDesc('id')
                ->limit(8)
                ->get(['failed_at', 'exception'])
                ->map(fn (object $failure): array => [
                    'at' => $failure->failed_at,
                    'reason' => $this->failureReason($failure->exception),
                ])->all();
        } catch (QueryException) {
            return null;
        }
    }

    private function failureReason(string $exception): string
    {
        $line = Str::before($exception, "\n");
        $class = Str::before($line, ':');

        return match (true) {
            is_a($class, TimeoutExceededException::class, true) => 'A tarefa excedeu o tempo de execução.',
            is_a($class, ModelNotFoundException::class, true) => 'O cadastro da loja ou a conta do responsável não foi localizado.',
            is_a($class, QueryException::class, true) => 'Falha ao gravar ou consultar o banco de dados.',
            is_a($class, TransportExceptionInterface::class, true) => 'O serviço de e-mail falhou ao enviar o convite.',
            is_a($class, LockTimeoutException::class, true) => 'Outra operação estava usando o bloqueio de provisionamento.',
            str_contains($line, 'cPanel') || str_contains($line, 'UAPI Mysql::') => 'O provisionamento do banco pelo cPanel falhou.',
            default => 'A tarefa falhou. Consulte o log do worker no horário da ocorrência.',
        };
    }

    private function queueName(): string
    {
        return (string) config('queue.connections.database.queue', 'default');
    }
}
