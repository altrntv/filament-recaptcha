<?php

namespace Altrntv\FilamentRecaptcha\Concerns;

use Altrntv\FilamentRecaptcha\Forms\Components\Recaptcha;
use Illuminate\Validation\ValidationException;

trait InteractsWithRecaptcha
{
    protected function getRecaptchaFormComponent(): Recaptcha
    {
        return Recaptcha::make('g-recaptcha-response');
    }

    public function dispatchRecaptchaReset(): void
    {
        $this->dispatch(
            (string) config('filament-recaptcha.reset_event', 'recaptcha-reset'),
        );
    }

    protected function onValidationError(ValidationException $exception): void
    {
        $this->dispatchRecaptchaReset();

        if (is_callable([parent::class, 'onValidationError'])) {
            parent::onValidationError($exception);
        }
    }
}
