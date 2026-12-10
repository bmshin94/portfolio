<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * 관리 화면에 로그인하는 사이트 주인 계정.
 * 계정은 php artisan portfolio:create-admin 으로만 만든다.
 */
class User extends Authenticatable
{
    protected $fillable = ['email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }
}
