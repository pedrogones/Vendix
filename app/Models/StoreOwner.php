<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class StoreOwner extends Model
{
    use CentralConnection;

    protected $fillable = ['name', 'email', 'cpf', 'phone', 'birth_date', 'password'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'password' => 'hashed'];
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }
}
