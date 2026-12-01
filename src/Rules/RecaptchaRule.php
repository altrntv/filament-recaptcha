<?php

namespace Altrntv\FilamentRecaptcha\Rules;

use Altrntv\FilamentRecaptcha\Http\RecaptchaVerifier;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class RecaptchaRule implements ValidationRule
{
    public function __construct(
        protected ?RecaptchaVerifier $verifier = null,
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $verifier = $this->verifier ?? app(RecaptchaVerifier::class);

        if (!$verifier->isConfigured()) {
            return;
        }

        $result = $verifier->verify(
            is_string($value) ? $value : null,
            request()->ip(),
        );

        /** @phpstan-ignore-next-line nullCoalesce.offset */
        if ($result['success'] ?? false) {
            return;
        }

        $errorCodes = $result['error-codes'] ?? [];

        if ($errorCodes === []) {
            $fail(__('filament-recaptcha::validation.failed'));

            return;
        }

        foreach ($errorCodes as $errorCode) {
            $key = "filament-recaptcha::validation.{$errorCode}";
            $message = __($key);

            $fail($message === $key ? __('filament-recaptcha::validation.failed') : $message);
        }
    }
}
