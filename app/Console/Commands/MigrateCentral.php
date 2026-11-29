<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class MigrateCentral extends Command
{
    protected $signature = 'vendix:central-migrate {--force : Executar em produção}';

    protected $description = 'Prepara o banco do Motor Central Vendix';

    public function handle(): int
    {
        if (! config('tenancy.enabled') || Schema::hasTable('users')) {
            $this->error('Ative o Motor Central Vendix e aponte DB_DATABASE para um banco central separado.');

            return self::FAILURE;
        }

        return $this->call('migrate', [
            '--force' => $this->option('force'),
            '--path' => [
                'database/central',
                'database/migrations/0001_01_01_000001_create_cache_table.php',
                'database/migrations/0001_01_01_000002_create_jobs_table.php',
            ],
        ]);
    }
}
