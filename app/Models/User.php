<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Filament\Panel\Concerns\HasUserMenu;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements HasAvatar, FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    protected string $guard_name = 'web';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'cpf',
        'phone',
        'birth_date',
        'archive_id',
        'custom_fields',
        'avatar_url'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'birth_date' => 'date',
            'password' => 'hashed',
        ];
    }

    public function client()
    {
        return $this->hasOne(Client::class);
    }

    public function productFavorites(): HasMany
    {
        return $this->hasMany(ProductFavorite::class);
    }

    public function favoriteProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_favorites')
            ->withTimestamps();
    }
//    public function avatar()
//    {
//        return $this->belongsTo(Archive::class, 'archive_id');
//    }

    public function getFilamentAvatarUrl(): ?string
    {
        if (! $this->avatar_url) {
            return null;
        }

        return tenancy()->initialized
            ? Storage::disk('public')->url($this->avatar_url)
            : asset('storage/' . $this->avatar_url);
    }
    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() !== 'admin') {
            return false;
        }

        $onlyCustomer = $this->hasRole('Cliente') && ! $this->hasAnyRole(['Admin', 'Gestor', 'Operador', 'Leitor']);

        return ! $onlyCustomer && $this->can('view-dashboard');
    }
//    public function setAvatarAttribute($value): void
//    {
//        $this->attributes['avatar'] = $value ? 'avatars/' . $value : null;
//    }
//
//    public function getAvatarUrlAttribute(): ?string
//    {
//        return $this->avatar ? asset('storage/' . $this->avatar) : null;
//    }
//}
}
