<?php

namespace Altrntv\FilamentRecaptcha\Concerns;

use Altrntv\FilamentRecaptcha\Forms\Components\Recaptcha;
use Filament\Facades\Filament;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Validation\ValidationException;

/**
 * Recaptcha for a page extending Filament's `Login`. Overriding `form()` is
 * fine — keep `$this->getRecaptchaFormComponent()` in the schema.
 */
trait InteractsWithRecaptchaLogin
{
    use InteractsWithRecaptcha {
        getRecaptchaFormComponent as getBaseRecaptchaFormComponent;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
                $this->getRecaptchaFormComponent(),
            ]);
    }

    protected function getRecaptchaFormComponent(): Recaptcha
    {
        return $this->getBaseRecaptchaFormComponent()
            ->hidden(fn(): bool => $this->hasPassedRecaptchaForSubmittedUser());
    }

    protected function throwFailureValidationException(): never
    {
        $this->dispatchRecaptchaReset();

        throw ValidationException::withMessages([
            'data.email' => __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }

    /**
     * Filament validates the login form again when the multi-factor challenge is
     * submitted, but Google accepts a token only once. A pending challenge
     * proves Recaptcha already passed — provided it belongs to the user in the
     * form, so a challenge started for one account cannot skip Recaptcha for
     * another.
     */
    protected function hasPassedRecaptchaForSubmittedUser(): bool
    {
        if (blank($this->userUndertakingMultiFactorAuthentication)) {
            return false;
        }

        try {
            $challenge = decrypt($this->userUndertakingMultiFactorAuthentication);
        } catch (DecryptException) {
            return false;
        }

        $authProvider = Filament::auth()->getProvider(); /** @phpstan-ignore-line */
        $submittedUser = $authProvider->retrieveByCredentials(
            $this->getCredentialsFromFormData($this->data ?? []),
        );

        if (!$submittedUser) {
            return false;
        }

        // Newer Filament versions store the identifier together with a key scoped to the guard and user class.
        if (is_array($challenge)) {
            return is_string($challenge['userKey'] ?? null)
                && hash_equals($challenge['userKey'], Filament::getUserScopedAuthIdentifier($submittedUser));
        }

        return $submittedUser->getAuthIdentifier() === $challenge;
    }
}
