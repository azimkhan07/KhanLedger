<?php

namespace App\Models;

use App\Support\Avatar;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Admin extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'admins';

    protected $fillable = [
        'name', 'email', 'avatar', 'password', 'status', 'is_super_admin', 'preferences', 'email_verified_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'preferences' => 'array',
        ];
    }

    public function isSuperAdmin(): bool { return true; }
    public function isShopOwner(): bool { return false; }
    public function isStaff(): bool { return false; }
    public function effectiveCountryCode(): ?string { return $this->preferences['country_code'] ?? null; }
    public function avatarUrl(): string { return asset($this->avatar ?: Avatar::DEFAULT); }
}
