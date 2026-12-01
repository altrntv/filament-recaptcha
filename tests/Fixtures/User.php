<?php

namespace Altrntv\FilamentRecaptcha\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = ['id'];
}
