<?php

namespace App\Filament\Auth\Responses;

use App\Filament\Pages\ControlPanel;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse | Redirector
    {
        $request->session()->forget('url.intended');

        return redirect()->to(ControlPanel::getUrl(panel: 'admin'));
    }
}
