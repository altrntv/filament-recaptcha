<?php

declare(strict_types=1);

namespace Altrntv\FilamentRecaptcha\Pages\Auth\PasswordReset;

use Altrntv\FilamentRecaptcha\Concerns\InteractsWithRecaptchaPasswordReset;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;

class RequestPasswordReset extends BaseRequestPasswordReset
{
    use InteractsWithRecaptchaPasswordReset;
}
