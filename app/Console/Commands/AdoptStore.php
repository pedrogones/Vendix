<?php

namespace App\Console\Commands;

use App\Tenancy\StoreManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class AdoptStore extends Command
{
    protected $signature = 'vendix:adopt-store
        {slug : Rótulo do subdomínio da loja}
        {database : Banco MySQL existente, no servidor do banco central}
        {--name= : Nome exibido na loja}
        {--public-files= : Diretório de arquivos públicos da instalação existente}
        {--private-files= : Diretório de arquivos privados da instalação existente}
        {--force : Confirmar a adoção em produção}';

    protected $description = 'Registra e prepara uma instalação Vendix existente como loja';

    public function handle(StoreManager $manager): int
    {
        if (! config('tenancy.enabled')) {
            $this->error('Ative o Motor Central Vendix antes de adotar a loja.');

            return self::FAILURE;
        }

        if (app()->isProduction() && ! $this->option('force') && ! $this->confirm('A instalação existente está em manutenção e o backup foi verificado?')) {
            return self::FAILURE;
        }

        $company = config('app.company');
        $store = $manager->register([
            ...$company,
            'name' => $this->option('name') ?: $company['name'],
            'slug' => $this->argument('slug'),
        ], $this->argument('database'));

        $defaults = [
            'public' => config('filesystems.disks.public.root'),
            'local' => config('filesystems.disks.local.root'),
        ];

        $manager->prepare($store, [
            'public' => $this->option('public-files') ?: (File::isDirectory($defaults['public']) ? $defaults['public'] : null),
            'local' => $this->option('private-files') ?: (File::isDirectory($defaults['local']) ? $defaults['local'] : null),
        ]);

        $this->info('Loja adotada em '.$store->host().' com status '.$store->refresh()->status.'.');

        return self::SUCCESS;
    }
}
