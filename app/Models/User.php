<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_CUSTOMER = 'customer';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_OFFICER = 'officer';
    public const ROLE_EO = 'eo';
    public const ROLE_EO_STAFF = 'eo_staff';

    protected $fillable = ['name', 'email', 'password', 'phone', 'role', 'is_active', 'eo_id', 'organization_name', 'commission_rate'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isOfficer(): bool
    {
        return $this->role === self::ROLE_OFFICER;
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    public function isEo(): bool
    {
        return $this->role === self::ROLE_EO;
    }

    public function isEoStaff(): bool
    {
        return $this->role === self::ROLE_EO_STAFF;
    }

    /** The EO whose data this account may touch (an EO owns itself, staff belong to one). */
    public function ownerEoId(): ?int
    {
        return match ($this->role) {
            self::ROLE_EO => $this->id,
            self::ROLE_EO_STAFF => $this->eo_id,
            default => null,
        };
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(EoPayout::class, 'eo_id');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(self::class, 'eo_id')->where('role', self::ROLE_EO_STAFF);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
