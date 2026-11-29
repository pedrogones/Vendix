<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class StoreInvitationController extends Controller
{
    public function show(Request $request)
    {
        $this->requireStore($request);

        return view('portal.store-invitation');
    }

    public function accept(Request $request)
    {
        $this->requireStore($request);
        $data = $request->validate(['password' => ['required', 'confirmed', PasswordRule::min(12)]]);

        $status = Password::broker('users')->reset([
            'email' => $request->query('email'),
            'token' => $request->query('token'),
            'password' => $data['password'],
        ], function (User $user, string $password): void {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['password' => 'Convite expirado ou já utilizado. Solicite um novo convite.']);
        }

        return redirect()->route('filament.admin.auth.login');
    }

    private function requireStore(Request $request): void
    {
        abort_unless(tenancy()->initialized && $request->query('store') === tenant('id'), 404);
    }
}
