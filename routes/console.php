<?php

use Composer\InstalledVersions;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('vendix:deployment-check {mode}', function (): int {
    $expected = config('tenancy.enabled') ? 'central' : 'standalone';

    if ($this->argument('mode') !== $expected) {
        $this->error("O modo configurado nesta instalação é $expected.");

        return 1;
    }

    $panelPackages = ['filament/filament', 'filament/support', 'livewire/livewire'];
    $lockPath = base_path('composer.lock');
    $packages = is_readable($lockPath) ? json_decode(file_get_contents($lockPath), true)['packages'] ?? [] : [];
    $versions = array_column($packages, 'version', 'name');

    foreach ($panelPackages as $package) {
        $locked = $versions[$package] ?? null;
        $installed = InstalledVersions::isInstalled($package) ? InstalledVersions::getPrettyVersion($package) : null;

        if ($locked === null || $installed !== $locked) {
            $this->error(sprintf('%s instalado: %s. Versão no composer.lock: %s.', $package, $installed ?? 'ausente', $locked ?? 'ausente'));
            $this->line('Execute composer install --no-dev --optimize-autoloader e repita o pós-deploy.');

            return 1;
        }
    }

    return 0;
})->purpose('Verifica o modo da instalação e as versões do painel antes do pós-deploy');
