<?php

namespace App\Tenancy;

use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;

class StoreInvitation
{
    public function send(Store $store, StoreManager $manager): void
    {
        if ($store->status !== Store::ACTIVE || ! $store->owner_email) {
            return;
        }

        $manager->inStore($store, function () use ($store): void {
            $owner = User::query()->where('email', $store->owner_email)->firstOrFail();
            $token = Password::broker('users')->createToken($owner);
            $path = URL::temporarySignedRoute('store.invitation', now()->addMinutes(config('auth.passwords.users.expire')), [
                'store' => $store->id,
                'email' => $owner->email,
                'token' => $token,
            ], absolute: false);

            $url = $store->publicUrl($path);

            Mail::raw("Você está convidado a administrar {$store->name}.\n\nDefina sua senha neste link temporário:\n$url", function ($message) use ($owner): void {
                $message->to($owner->email)->subject('Convite para sua loja Vendix');
            });
        });
    }
}
