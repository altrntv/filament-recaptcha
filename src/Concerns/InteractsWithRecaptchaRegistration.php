<?php

namespace Altrntv\FilamentRecaptcha\Concerns;

use Filament\Schemas\Schema;

/**
 * Recaptcha for a page extending Filament's `Register`. Overriding `form()` is
 * fine — keep `$this->getRecaptchaFormComponent()` in the schema.
 */
trait InteractsWithRecaptchaRegistration
{
    use InteractsWithRecaptcha;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
                $this->getRecaptchaFormComponent(),
            ]);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeRegister(array $data): array
    {
        unset($data['g-recaptcha-response']);

        return parent::mutateFormDataBeforeRegister($data);
    }
}
