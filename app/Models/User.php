<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // TAMBAHKAN 'role', 'all_branches', dan 'is_active' di sini
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'all_branches',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'all_branches' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}