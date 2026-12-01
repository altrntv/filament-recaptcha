<?php

namespace Altrntv\FilamentRecaptcha\Forms\Components;

use Altrntv\FilamentRecaptcha\Http\RecaptchaVerifier;
use Altrntv\FilamentRecaptcha\RecaptchaPlugin;
use Altrntv\FilamentRecaptcha\Rules\RecaptchaRule;
use Closure;
use Filament\Forms\Components\Field;

class Recaptcha extends Field
{
    protected string $view = 'filament-recaptcha::components.recaptcha';

    protected string | Closure | null $theme = null;

    protected string | Closure | null $language = null;

    protected string | Closure | null $resetEvent = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->default(null);

        $this->dehydrated(false);

        $this->hiddenLabel();

        $this->visible(fn(): bool => $this->shouldRenderWidget());

        $this->required(fn(): bool => $this->shouldRenderWidget());

        $this->rule(fn(): RecaptchaRule => new RecaptchaRule(
            app(RecaptchaVerifier::class),
        ));

        $this->validationAttribute('reCAPTCHA');

        $this->validationMessages([
            'required' => fn(): string => __('filament-recaptcha::validation.missing-input-response'),
        ]);
    }

    public function theme(string | Closure | null $theme): static
    {
        $this->theme = $theme;

        return $this;
    }

    public function language(string | Closure | null $language): static
    {
        $this->language = $language;

        return $this;
    }

    public function resetEvent(string | Closure | null $resetEvent): static
    {
        $this->resetEvent = $resetEvent;

        return $this;
    }

    public function getTheme(): string
    {
        return $this->evaluate($this->theme)
            ?? $this->pluginTheme()
            ?? (string) config('filament-recaptcha.theme', 'auto');
    }

    public function getLanguage(): ?string
    {
        return $this->evaluate($this->language)
            ?? $this->pluginLanguage()
            ?? config('filament-recaptcha.language');
    }

    public function getResetEvent(): string
    {
        return $this->evaluate($this->resetEvent)
            ?? (string) config('filament-recaptcha.reset_event', 'recaptcha-reset');
    }

    public function getSiteKey(): ?string
    {
        return app(RecaptchaVerifier::class)->siteKey();
    }

    public function shouldRenderWidget(): bool
    {
        if (!app(RecaptchaVerifier::class)->isConfigured()) {
            return false;
        }

        return $this->pluginIsEnabled() !== false;
    }

    protected function pluginTheme(): ?string
    {
        return $this->plugin()?->getTheme();
    }

    protected function pluginLanguage(): ?string
    {
        return $this->plugin()?->getLanguage();
    }

    protected function pluginIsEnabled(): ?bool
    {
        return $this->plugin()?->isEnabled();
    }

    protected function plugin(): ?RecaptchaPlugin
    {
        $panel = filament()->getCurrentPanel();

        return $panel?->hasPlugin('filament-recaptcha') ? RecaptchaPlugin::get() : null;
    }
}
