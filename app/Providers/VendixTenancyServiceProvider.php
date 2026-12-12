<?php

namespace App\Providers;

use App\Tenancy\CentralQueueHealth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;
use LogicException;
use Stancl\Tenancy\Events\TenancyEnded;
use Stancl\Tenancy\Events\TenancyInitialized;
use Stancl\Tenancy\Listeners\BootstrapTenancy;
use Stancl\Tenancy\Listeners\RevertToCentralContext;

class VendixTenancyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(TenancyInitialized::class, BootstrapTenancy::class);
        Event::listen(TenancyEnded::class, RevertToCentralContext::class);

        if (! config('tenancy.enabled')) {
            return;
        }

        $central = config('tenancy.database.central_connection');

        if (config("database.connections.$central.driver") !== 'mysql' || config("database.connections.$central.url")) {
            throw new LogicException('O Motor Central Vendix exige MySQL configurado pelas variáveis DB_* individuais.');
        }

        config([
            'cache.default' => 'database',
            'cache.stores.database.connection' => $central,
            'cache.stores.database.lock_connection' => $central,
            'session.driver' => 'database',
            'session.connection' => $central,
            'session.domain' => null,
            'queue.connections.database.connection' => $central,
            'queue.connections.database.retry_after' => max(660, (int) config('queue.connections.database.retry_after')),
            'queue.failed.database' => $central,
        ]);

        if ($this->app->runningInConsole()) {
            $health = $this->app->make(CentralQueueHealth::class);
            Queue::looping($health->looping(...));
            Queue::before($health->starting(...));
            Queue::after($health->finished(...));
        }
    }
}
