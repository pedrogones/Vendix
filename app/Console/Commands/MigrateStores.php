<?php

namespace App\Console\Commands;

use App\Models\Store;
use App\Tenancy\StoreManager;
use Illuminate\Console\Command;
use Throwable;

class MigrateStores extends Command
{
    protected $signature = 'vendix:migrate-stores {--store= : Limitar a um subdomínio} {--force : Confirmar a atualização em produção}';

    protected $description = 'Aplica migrations e permissões aditivas aos bancos das lojas';

    public function handle(StoreManager $manager): int
    {
        if (! config('tenancy.enabled')) {
            $this->error('O Motor Central Vendix precisa estar habilitado.');

            return self::FAILURE;
        }

        if (app()->isProduction() && ! $this->option('force') && ! $this->confirm('Atualizar os bancos das lojas?')) {
            return self::FAILURE;
        }

        $stores = Store::query()->whereIn('status', [Store::ACTIVE, Store::SUSPENDED]);
        if ($this->option('store')) {
            $stores->where('slug', $this->option('store'));
        }

        $failed = false;
        foreach ($stores->lazyById() as $store) {
            try {
                $manager->upgrade($store);
                $this->info($store->slug.' atualizado.');
            } catch (Throwable $exception) {
                report($exception);
                $this->error($store->slug.' falhou na atualização.');
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
