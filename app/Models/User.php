<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'username',
        'email',
        'password',
        'is_active',
        'two_factor_enabled'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function roles()
        {
            return $this->belongsToMany(Role::class, 'user_role', 'user_id', 'role_id')
                        ->withTimestamps();
        }

    public function permissions()
        {
            return $this->roles()
                ->with('permissions') // eager load
                ->get()
                ->pluck('permissions')
                ->flatten()
                ->unique('id')
                ->values();
        }

}
