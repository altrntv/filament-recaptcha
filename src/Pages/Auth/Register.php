<?php

declare(strict_types=1);

namespace Altrntv\FilamentRecaptcha\Pages\Auth;

use Altrntv\FilamentRecaptcha\Concerns\InteractsWithRecaptchaRegistration;
use Filament\Auth\Pages\Register as BaseRegister;

class Register extends BaseRegister
{
    use InteractsWithRecaptchaRegistration;
}
