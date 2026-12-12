<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class CentralIntegration extends Model
{
    use CentralConnection;

    protected $primaryKey = 'provider';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['provider', 'api_key'];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return ['api_key' => 'encrypted'];
    }
}
