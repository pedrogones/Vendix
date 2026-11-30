<?php

namespace App\Filament\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class Login extends BaseLogin
{
    protected function getEmailFormComponent(): Component
    {
        return parent::getEmailFormComponent()->autocomplete('username');
    }

    public function getFormContentComponent(): Component
    {
        // Autofill can set the input values without firing an input event for Livewire.
        return parent::getFormContentComponent()->extraAttributes([
            'x-on:submit.capture' => <<<'JS'
                $el.querySelectorAll('input[autocomplete=username], input[autocomplete=current-password]')
                    .forEach((input) => input.dispatchEvent(new Event('input', { bubbles: true })))
                JS,
        ], merge: true);
    }

    public function getSubheading(): string | Htmlable | null
    {
        return new HtmlString('Não tem conta? ' . $this->registerAction->toHtml());
    }

    public function registerAction(): Action
    {
        return Action::make('register')
            ->label('Cadastre-se')
            ->url(filament()->getRegistrationUrl())
            ->link()
            ->extraAttributes(['class' => 'underline font-semibold']);
    }
}
