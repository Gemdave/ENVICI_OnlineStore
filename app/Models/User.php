<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;

    // Fields that may be mass-assigned.
    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    // Fields never exposed when the model is serialised.
    protected $hidden = ['password', 'remember_token'];

    // Attribute type conversions (the password is hashed automatically on assignment).
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // Role checks used across controllers and views.
    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function isEmployee(): bool
    {
        return $this->role === 'employee';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // Commission and admin fee settings (employees only).
    public function employeeProfile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    // Allocation and revision state (customers only).
    public function customerProfile(): HasOne
    {
        return $this->hasOne(CustomerProfile::class);
    }
}
