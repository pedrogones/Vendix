<?php

namespace App\Console\Commands;

use App\Models\CentralAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateCentralAdmin extends Command
{
    protected $signature = 'vendix:central-admin {email} {--name=}';

    protected $description = 'Cria uma conta de administração do Motor Central Vendix';

    public function handle(): int
    {
        if (! config('tenancy.enabled')) {
            $this->error('Ative o Motor Central Vendix antes de criar administradores.');

            return self::FAILURE;
        }

        $input = Validator::make([
            'name' => $this->option('name') ?: $this->ask('Nome'),
            'email' => $this->argument('email'),
            'password' => $this->secret('Senha'),
        ], [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:central_admins,email',
            'password' => ['required', Password::min(12)],
        ])->validate();

        CentralAdmin::query()->create($input);
        $this->info('Administrador central criado.');

        return self::SUCCESS;
    }
}
