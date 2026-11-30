<?php

use App\Models\Store;
use App\Tenancy\StoreRuntime;
use Stancl\Tenancy\Bootstrappers\DatabaseTenancyBootstrapper;
use Stancl\Tenancy\Bootstrappers\QueueTenancyBootstrapper;
use Stancl\Tenancy\Database\Models\Domain;
use Stancl\Tenancy\TenantDatabaseManagers\MySQLDatabaseManager;
use Stancl\Tenancy\UUIDGenerator;

return [
    'enabled' => env('VENDIX_TENANCY', false),
    'central_host' => strtolower(env('VENDIX_CENTRAL_HOST', 'central.vendix.test')),
    'store_domain' => strtolower(env('VENDIX_STORE_DOMAIN', 'vendix.test')),
    'trusted_proxies' => env('VENDIX_TRUSTED_PROXIES'),
    'legacy_redirect_slug' => env('VENDIX_LEGACY_REDIRECT_SLUG'),
    'tenant_model' => Store::class,
    'id_generator' => UUIDGenerator::class,
    'domain_model' => Domain::class,
    'central_domains' => [strtolower(env('VENDIX_CENTRAL_HOST', 'central.vendix.test'))],
    'bootstrappers' => [
        DatabaseTenancyBootstrapper::class,
        StoreRuntime::class,
        QueueTenancyBootstrapper::class,
    ],
    'database' => [
        'central_connection' => env('DB_CONNECTION', 'sqlite'),
        'template_tenant_connection' => null,
        'prefix' => (string) env('VENDIX_DB_PREFIX').'vendix_',
        'provisioner' => env('VENDIX_DB_PROVISIONER', 'mysql'),
        'cpanel' => [
            'url' => env('VENDIX_CPANEL_URL'),
            'user' => env('VENDIX_CPANEL_USER'),
            'token' => env('VENDIX_CPANEL_API_TOKEN'),
        ],
        'suffix' => '',
        'managers' => ['mysql' => MySQLDatabaseManager::class],
    ],
    'features' => [],
    'routes' => false,
    'migration_parameters' => [
        '--force' => true,
        '--path' => [database_path('migrations')],
        '--realpath' => true,
    ],
    'seeder_parameters' => ['--force' => true],
];
