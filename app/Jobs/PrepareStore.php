<?php

namespace App\Jobs;

use App\Models\Store;
use App\Tenancy\StoreInvitation;
use App\Tenancy\StoreManager;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PrepareStore implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    public int $uniqueFor = 3600;

    public bool $resetPassword = false;

    public function __construct(public string $storeId, public bool $inviteOnly = false, bool $resetPassword = false)
    {
        $this->resetPassword = $resetPassword;
    }

    public function uniqueId(): string
    {
        return ($this->inviteOnly ? 'invite:' : 'prepare:').$this->storeId;
    }

    public function handle(StoreManager $manager, StoreInvitation $invitation): void
    {
        $store = Store::query()->findOrFail($this->storeId);

        if (! $this->inviteOnly) {
            $manager->prepare($store);
        }

        $invitation->send($store->refresh(), $manager, $this->resetPassword);
    }
}
