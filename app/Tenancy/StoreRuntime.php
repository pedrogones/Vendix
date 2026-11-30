<?php

namespace App\Tenancy;

use App\Models\Store;
use App\Services\Storefront\StoreSettingsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Stancl\Tenancy\Contracts\Tenant;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;

class StoreRuntime implements TenancyBootstrapper
{
    private array $original = [];

    public function bootstrap(Tenant $tenant): void
    {
        /** @var Store $tenant */
        $root = storage_path('app/tenants/'.$tenant->getTenantKey());

        $company = $tenant->company();
        try {
            $company = array_replace($company, app(StoreSettingsService::class)->overlay());
        } catch (\Throwable) {
            // A tabela ainda pode não existir no primeiro migrate da loja.
        }

        $settings = [
            'app.company' => $company,
            'cache.default' => 'database',
            'cache.stores.database.connection' => 'tenant',
            'cache.stores.database.lock_connection' => 'tenant',
            'session.driver' => 'database',
            'session.connection' => 'tenant',
            'session.domain' => null,
            'session.cookie' => config('session.cookie').'_'.str_replace('-', '', $tenant->getTenantKey()),
            'filesystems.default' => 'local',
            'filesystems.disks.local.root' => $root.'/private',
            'filesystems.disks.public.root' => $root.'/public',
            'filesystems.disks.public.url' => '/media',
        ];

        foreach ($settings as $key => $value) {
            $this->original[$key] = config($key);
        }

        config($settings);
        $this->forgetResolvedServices();
    }

    public function revert(): void
    {
        if ($this->original === []) {
            return;
        }

        config($this->original);
        $this->original = [];
        $this->forgetResolvedServices();
    }

    private function forgetResolvedServices(): void
    {
        Cache::purge('database');
        Storage::forgetDisk(['local', 'public']);
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');
        app()->forgetInstance('cache.store');
        app()->forgetInstance('auth.password');
        app()->forgetInstance('auth.password.broker');
        Facade::clearResolvedInstance('session.store');
        Facade::clearResolvedInstance('auth.password');
        Auth::forgetGuards();
        Auth::shouldUse('web');

        $permissions = app(PermissionRegistrar::class);
        $permissions->clearPermissionsCollection();
        $permissions->initializeCache();
    }
}
