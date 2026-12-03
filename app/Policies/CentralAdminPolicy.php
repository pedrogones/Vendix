<?php

namespace App\Policies;

use App\Models\CentralAdmin;
use Illuminate\Contracts\Auth\Authenticatable;

class CentralAdminPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return $user instanceof CentralAdmin && ! tenancy()->initialized;
    }

    public function create(Authenticatable $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(Authenticatable $user, CentralAdmin $admin): bool
    {
        return $this->viewAny($user);
    }
}
