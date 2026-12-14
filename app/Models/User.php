<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Avatar;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'avatar',
        'role',
        'country_code',
        'owner_id',
        'is_super_admin',
        'status',
        'password',
        'preferences',
        'permissions',
        'allowed_locales',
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
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'preferences' => 'array',
            'permissions' => 'array',
            'allowed_locales' => 'array',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin || $this->role === 'super_admin';
    }

    public function isShopOwner(): bool
    {
        return ! $this->isSuperAdmin() && $this->role === 'shop_owner';
    }

    public function isStaff(): bool
    {
        return ! $this->isSuperAdmin() && $this->role === 'staff';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(self::class, 'owner_id');
    }

    public function staffMembers(): HasMany
    {
        return $this->hasMany(self::class, 'owner_id');
    }

    /**
     * The country that governs taxes/language for this account.
     * Staff inherit the country of their shop owner.
     */
    public function effectiveCountryCode(): ?string
    {
        if ($this->isStaff() && $this->owner) {
            return $this->owner->country_code ?: $this->country_code;
        }

        return $this->country_code ?: ($this->preferences['country_code'] ?? null);
    }

    public function avatarUrl(): string
    {
        return asset($this->avatar ?: Avatar::DEFAULT);
    }
}
