<?php

namespace App\Tenancy;

use App\Models\Store;
use App\Models\StoreOwner;
use App\Models\User;
use Database\Seeders\CashRegisterPermissionsSeeder;
use Database\Seeders\ChatOrdersPermissionsSeeder;
use Database\Seeders\CouponsPermissionsSeeder;
use Database\Seeders\DeliveryPermissionsSeeder;
use Database\Seeders\InstagramStoryPermissionsSeeder;
use Database\Seeders\OperatorPermissionsSeeder;
use Database\Seeders\SalesStockPermissionsSeeder;
use Database\Seeders\StoreAssistantPermissionsSeeder;
use Database\Seeders\StorefrontThemePermissionsSeeder;
use Database\Seeders\StoreRolesSeeder;
use Database\Seeders\StoreSettingsPermissionsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Stancl\Tenancy\Exceptions\TenantDatabaseDoesNotExistException;
use Throwable;

class StoreManager
{
    public function register(array $data, ?string $existingDatabase = null): Store
    {
        $data = Validator::make($data, [
            'slug' => ['required', 'regex:/\A[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\z/'],
            'name' => 'required|string|max:255',
            'store_owner_id' => ['nullable', 'integer', Rule::exists(StoreOwner::class, 'id')],
            'owner_name' => $existingDatabase ? 'nullable|string|max:255' : 'required_without:store_owner_id|nullable|string|max:255',
            'owner_email' => $existingDatabase ? 'nullable|email|max:255' : 'required_without:store_owner_id|nullable|email|max:255',
            'cnpj' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:32',
            'address' => 'nullable|string|max:255',
        ])->validate();

        $host = $data['slug'].'.'.config('tenancy.store_domain');
        if ($host === config('tenancy.central_host') || strlen($host) > 253) {
            throw ValidationException::withMessages(['data.slug' => 'Este endereço está reservado.']);
        }

        $id = (string) Str::uuid();
        $database = $existingDatabase ?? config('tenancy.database.prefix').str_replace('-', '', $id);
        $central = DB::connection(config('tenancy.database.central_connection'));

        if (! preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $database) || strcasecmp($database, $central->getDatabaseName()) === 0) {
            throw new RuntimeException('Informe um banco MySQL válido e separado do banco central.');
        }

        if ($existingDatabase) {
            $registered = Store::query()->where('slug', $data['slug'])->first();
            if ($registered?->adopted && $registered->tenancy_db_name === $existingDatabase && $registered->host() === $host) {
                return $registered;
            }
        }

        return $central->transaction(function () use ($data, $id, $database, $host, $existingDatabase): Store {
            if (isset($data['store_owner_id'])) {
                $owner = StoreOwner::query()->findOrFail($data['store_owner_id']);
                $data['owner_name'] = $owner->name;
                $data['owner_email'] = $owner->email;
            }

            $store = Store::query()->create([
                ...$data,
                'id' => $id,
                'tenancy_db_name' => $database,
                'status' => Store::PENDING,
                'adopted' => $existingDatabase !== null,
            ]);
            $store->domains()->create(['domain' => $host]);

            return $store;
        });
    }

    public function prepare(Store $store, array $legacyFiles = []): void
    {
        $this->withProvisionLock($store, function () use ($store, $legacyFiles): void {
            $store->refresh();

            if (! in_array($store->status, [Store::PENDING, Store::FAILED], true)) {
                return;
            }

            try {
                $this->prepareDatabase($store);

                $this->inStore($store, function () use ($store, $legacyFiles): void {
                    if ($store->adopted) {
                        foreach (['migrations', 'users', 'products', 'sales', 'role_has_permissions'] as $table) {
                            if (! Schema::hasTable($table)) {
                                throw new RuntimeException("A instalação existente não contém a tabela $table.");
                            }
                        }
                    }

                    $this->migrateCurrentStore($store->adopted);

                    if ($store->adopted) {
                        $this->copyLegacyFiles($legacyFiles);

                        return;
                    }

                    $profile = $store->owner;
                    $owner = User::query()->firstOrCreate(['email' => $store->owner_email], [
                        'name' => $store->owner_name,
                        'password' => $profile?->password ?? Hash::make(Str::random(48)),
                        'cpf' => $profile?->cpf,
                        'phone' => $profile?->phone,
                        'birth_date' => $profile?->birth_date,
                    ]);
                    $owner->assignRole('Admin');
                });

                $store->update(['status' => Store::ACTIVE]);
            } catch (Throwable $exception) {
                $store->update(['status' => Store::FAILED]);
                throw $exception;
            }
        });
    }

    public function updateDetails(Store $store, array $data): Store
    {
        return $this->withProvisionLock($store, function () use ($store, $data): Store {
            $store->refresh();
            $data = Arr::only($data, ['name', 'owner_name', 'owner_email', 'cnpj', 'phone', 'address']);
            $email = trim((string) (array_key_exists('owner_email', $data) ? $data['owner_email'] : $store->owner_email));
            $isProvisioned = $store->adopted || in_array($store->status, [Store::ACTIVE, Store::SUSPENDED], true);

            if ($isProvisioned && $email !== '' && strcasecmp($email, (string) $store->owner_email) !== 0) {
                try {
                    $isAdmin = $this->inStore($store, fn (): bool => User::query()->where('email', $email)->first()?->hasRole('Admin') ?? false);
                } catch (QueryException|TenantDatabaseDoesNotExistException) {
                    throw ValidationException::withMessages(['data.owner_email' => 'Não foi possível consultar as contas dessa loja.']);
                }

                if (! $isAdmin) {
                    throw ValidationException::withMessages(['data.owner_email' => 'Informe o e-mail de uma conta administradora desta loja.']);
                }
            }

            if (strcasecmp($email, (string) $store->owner_email) !== 0) {
                $data['store_owner_id'] = null;
            }

            $store->update($data);

            return $store;
        });
    }

    private function withProvisionLock(Store $store, callable $operation): mixed
    {
        return Cache::store('database')->lock('store-provision:'.$store->id, 3600)->block(5, $operation);
    }

    private function prepareDatabase(Store $store): void
    {
        if (! $store->adopted && config('tenancy.database.provisioner') === 'cpanel') {
            $databaseConfig = $store->database()->connection();
            app(CpanelDatabaseProvisioner::class)->provision(
                $store->tenancy_db_name,
                (string) ($databaseConfig['username'] ?? ''),
            );

            return;
        }

        $manager = $store->database()->manager();
        if ($manager->databaseExists($store->tenancy_db_name)) {
            return;
        }

        if ($store->adopted) {
            throw new RuntimeException('O banco da instalação existente não foi encontrado.');
        }

        if (! $manager->createDatabase($store)) {
            throw new RuntimeException('Não foi possível criar o banco da loja.');
        }
    }

    public function upgrade(Store $store): void
    {
        $this->inStore($store, fn () => $this->migrateCurrentStore(true));
    }

    public function inStore(Store $store, callable $operation): mixed
    {
        if (tenancy()->initialized) {
            throw new RuntimeException('Esta operação deve iniciar no contexto central.');
        }

        try {
            tenancy()->initialize($store);

            return $operation();
        } finally {
            tenancy()->end();
        }
    }

    private function migrateCurrentStore(bool $preserveRoles): void
    {
        if (Artisan::call('migrate', ['--database' => 'tenant', '--force' => true]) !== 0) {
            throw new RuntimeException('Falha ao aplicar migrations da loja.');
        }

        $seeders = $preserveRoles
            ? [
                SalesStockPermissionsSeeder::class, CashRegisterPermissionsSeeder::class,
                ChatOrdersPermissionsSeeder::class, DeliveryPermissionsSeeder::class, CouponsPermissionsSeeder::class, OperatorPermissionsSeeder::class,
                StorefrontThemePermissionsSeeder::class,
                StoreAssistantPermissionsSeeder::class,
                StoreSettingsPermissionsSeeder::class,
                InstagramStoryPermissionsSeeder::class,
            ]
            : [StoreRolesSeeder::class];

        foreach ($seeders as $seeder) {
            app($seeder)->run();
        }
    }

    private function copyLegacyFiles(array $sources): void
    {
        foreach (['public', 'local'] as $disk) {
            $source = $sources[$disk] ?? null;

            if ($source && (! File::isDirectory($source) || ! File::copyDirectory($source, config("filesystems.disks.$disk.root")))) {
                throw new RuntimeException("Falha ao copiar os arquivos do disco $disk.");
            }
        }
    }
}
