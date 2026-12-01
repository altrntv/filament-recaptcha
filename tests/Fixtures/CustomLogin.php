<?php

namespace Altrntv\FilamentRecaptcha\Tests\Fixtures;

use Altrntv\FilamentRecaptcha\Concerns\InteractsWithRecaptchaLogin;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Schema;

class CustomLogin extends BaseLogin
{
    use InteractsWithRecaptchaLogin;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRecaptchaFormComponent(),
            ]);
    }
}
