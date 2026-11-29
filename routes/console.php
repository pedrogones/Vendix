<?php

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

    return 0;
})->purpose('Verifica o modo da instalação antes do pós-deploy');
