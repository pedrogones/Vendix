<?php

namespace App\Http\Controllers;

use App\Support\BrMasks;
use Illuminate\View\View;

class CustomerAccountController extends Controller
{
    public function show(): View
    {
        $user = auth()->user();
        abort_unless($user, 403);
        $client = $user->client;

        return view('portal.account', [
            'user' => $user,
            'client' => $client,
            'cpf' => BrMasks::formatCpf($client?->cpf),
            'phone' => BrMasks::formatPhone($client?->phone),
        ]);
    }
}
