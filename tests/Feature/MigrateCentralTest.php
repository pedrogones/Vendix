<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class MigrateCentralTest extends TestCase
{
    private const CONNECTION = 'central_fixture';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'tenancy.enabled' => true,
            'tenancy.database.central_connection' => self::CONNECTION,
            'database.connections.'.self::CONNECTION => ['driver' => 'sqlite', 'database' => ':memory:'],
        ]);
    }

    public function test_migrates_an_existing_central_with_legacy_users_on_the_configured_connection(): void
    {
        $this->installCentralSchema();
        $this->createLegacyUsers();
        $this->registerStoreDatabase('banco-da-loja');

        $this->artisan('vendix:central-migrate', ['--force' => true])->assertSuccessful();

        $this->assertTrue(Schema::connection(self::CONNECTION)->hasTable('store_owners'));
        $this->assertTrue(Schema::connection(self::CONNECTION)->hasColumn('tenants', 'store_owner_id'));
        $this->assertSame('Usuário legado', DB::connection(self::CONNECTION)->table('users')->value('name'));
        $this->assertFalse(Schema::hasTable('store_owners'));
    }

    public function test_rejects_a_store_database_instead_of_creating_central_tables_in_it(): void
    {
        $this->createLegacyUsers();

        $this->artisan('vendix:central-migrate', ['--force' => true])->assertFailed();

        $this->assertFalse(Schema::connection(self::CONNECTION)->hasTable('tenants'));
    }

    public function test_rejects_a_registered_store_database_even_if_central_tables_are_present(): void
    {
        $this->installCentralSchema();
        $this->registerStoreDatabase(DB::connection(self::CONNECTION)->getDatabaseName());

        $this->artisan('vendix:central-migrate', ['--force' => true])->assertFailed();

        $this->assertFalse(Schema::connection(self::CONNECTION)->hasTable('store_owners'));
    }

    private function installCentralSchema(): void
    {
        $this->artisan('migrate', [
            '--database' => self::CONNECTION,
            '--path' => 'database/central/2026_11_29_000001_create_motor_central_tables.php',
            '--force' => true,
        ])->assertSuccessful();
    }

    private function createLegacyUsers(): void
    {
        Schema::connection(self::CONNECTION)->create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });

        DB::connection(self::CONNECTION)->table('users')->insert(['name' => 'Usuário legado']);
    }

    private function registerStoreDatabase(string $database): void
    {
        DB::connection(self::CONNECTION)->table('tenants')->insert([
            'id' => (string) Str::uuid(),
            'slug' => 'loja-teste',
            'name' => 'Loja teste',
            'status' => 'active',
            'tenancy_db_name' => $database,
        ]);
    }
}
