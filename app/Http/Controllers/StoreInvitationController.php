<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class StoreInvitationController extends Controller
{
    public function show(Request $request)
    {
        $store = $this->requireStore($request);

        return response()->view('filament.auth.store-invitation', [
            'storeName' => $store->name,
            'resetPassword' => $request->boolean('reset'),
        ])
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store');
    }

    public function accept(Request $request)
    {
        $this->requireStore($request);
        $formUrl = $request->getSchemeAndHttpHost().$request->getRequestUri();

        try {
            $data = $request->validate(['password' => ['required', 'confirmed', PasswordRule::min(12)]]);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($formUrl);
        }


        $status = Password::broker('users')->reset([
            'email' => $request->query('email'),
            'token' => $request->query('token'),
            'password' => $data['password'],
        ], function (User $user, string $password): void {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['password' => 'Este link expirou ou já foi usado. Solicite um novo link.'])
                ->redirectTo($formUrl);
        }

        // Vitrine e painel usam a mesma sessão web da loja.
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('filament.admin.auth.login')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store');
    }

    private function requireStore(Request $request): Store
    {
        $store = tenant();
        $email = $request->query('email');

        abort_unless($store instanceof Store && $request->query('store') === $store->id
            && is_string($email) && strcasecmp($email, (string) $store->owner_email) === 0, 404);

        return $store;
    }
}
