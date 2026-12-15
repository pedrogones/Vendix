<?php

namespace App\Tenancy;

use App\Mail\StoreOwnerAccess;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;

class StoreInvitation
{
    public function send(Store $store, StoreManager $manager, bool $resetPassword = false): void
    {
        if ($store->status !== Store::ACTIVE || ! $store->owner_email) {
            return;
        }

        $manager->inStore($store, function () use ($store, $resetPassword): void {
            $owner = User::query()->where('email', $store->owner_email)->firstOrFail();
            abort_unless($owner->hasRole('Admin'), 403);

            $expiresIn = (int) config('auth.passwords.users.expire');
            $token = Password::broker('users')->createToken($owner);
            $path = URL::temporarySignedRoute('store.invitation', now()->addMinutes($expiresIn), [
                'store' => $store->id,
                'email' => $owner->email,
                'token' => $token,
                'reset' => $resetPassword ? '1' : null,
            ], absolute: false);

            Mail::to($owner->email)->send(new StoreOwnerAccess(
                $owner->name,
                $store->name,
                $store->publicUrl('/admin/login'),
                $store->publicUrl($path),
                $expiresIn,
                $resetPassword,
            ));
        });
    }
}
