<?php

namespace App\Models;

use Database\Factories\UserFactory;

use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Foundation\Auth\User
    as Authenticatable;

use Illuminate\Notifications\Notifiable;

use Laravel\Fortify\TwoFactorAuthenticatable;

use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens,
        HasFactory,
        Notifiable,
        TwoFactorAuthenticatable;

    /**
     * MASS ASSIGNMENT
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'phone'
    ];

    /**
     * HIDDEN ATTRIBUTES
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * ATTRIBUTE CASTS
     */
    protected function casts(): array
    {
        return [

            'email_verified_at' =>
                'datetime',

            'password' =>
                'hashed',

            'two_factor_confirmed_at' =>
                'datetime',

            'is_active' =>
                'boolean',
            
            'phone' =>
                'string'
        ];
    }

    /**
     * CHECK ADMIN ROLE
     */
    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    /**
     * CHECK STAFF ROLE
     */
    public function isStaff()
    {
        return $this->role === 'staff';
    }
}