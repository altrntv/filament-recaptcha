<?php

namespace Altrntv\FilamentRecaptcha\Concerns;

use Filament\Schemas\Schema;

/**
 * Recaptcha for a page extending Filament's `RequestPasswordReset`. Overriding
 * `form()` is fine — keep `$this->getRecaptchaFormComponent()`
 * in the schema.
 */
trait InteractsWithRecaptchaPasswordReset
{
    use InteractsWithRecaptcha;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getEmailFormComponent(),
                $this->getRecaptchaFormComponent(),
            ]);
    }

    public function request(): void
    {
        parent::request();

        $this->dispatchRecaptchaReset();
    }
}
