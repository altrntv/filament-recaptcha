<?php

declare(strict_types=1);

namespace Altrntv\FilamentRecaptcha\Pages\Auth;

use Altrntv\FilamentRecaptcha\Concerns\InteractsWithRecaptchaLogin;
use Filament\Auth\Pages\Login as BaseLogin;

class Login extends BaseLogin
{
    use InteractsWithRecaptchaLogin;
}
