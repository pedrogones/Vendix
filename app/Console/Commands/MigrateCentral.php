<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrateCentral extends Command
{
    protected $signature = 'vendix:central-migrate {--force : Executar em produção}';

    protected $description = 'Prepara o banco do Motor Central Vendix';

    public function handle(): int
    {
        if (! config('tenancy.enabled') || tenancy()->initialized) {
            $this->error('Execute este comando no Motor Central Vendix com a Central habilitada.');

            return self::FAILURE;
        }

        $connection = config('tenancy.database.central_connection');
        $database = DB::connection($connection);
        $schema = $database->getSchemaBuilder();
        $hasCentralSchema = $schema->hasTable('central_admins')
            && $schema->hasTable('domains')
            && $schema->hasColumn('tenants', 'tenancy_db_name');

        if ($hasCentralSchema && $database->table('tenants')
            ->whereRaw('LOWER(tenancy_db_name) = ?', [strtolower($database->getDatabaseName())])
            ->exists()) {
            $this->error('DB_DATABASE aponta para um banco cadastrado como loja. Configure um banco separado para a Central.');

            return self::FAILURE;
        }

        if (! $hasCentralSchema && $schema->hasTable('users')) {
            $this->error('O banco tem uma tabela de usuários, mas não tem o esquema da Central. Confira o DB_DATABASE.');

            return self::FAILURE;
        }

        return $this->call('migrate', [
            '--database' => $connection,
            '--force' => $this->option('force'),
            '--path' => [
                'database/central',
                'database/migrations/0001_01_01_000001_create_cache_table.php',
                'database/migrations/0001_01_01_000002_create_jobs_table.php',
            ],
        ]);
    }
}
