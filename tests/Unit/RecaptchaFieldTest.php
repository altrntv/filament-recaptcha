<?php

use Altrntv\FilamentRecaptcha\Forms\Components\Recaptcha;
use Altrntv\FilamentRecaptcha\Http\RecaptchaVerifier;
use Filament\FilamentManager;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

beforeEach(function (): void {
    $this->app->instance('filament', new FilamentManager);

    config([
        'filament-recaptcha.site_key' => 'test-site-key',
        'filament-recaptcha.project_id' => 'test-project',
        'filament-recaptcha.api_key' => 'test-api-key',
    ]);

    Http::preventStrayRequests();
});

it('validates the field token against a reCAPTCHA Enterprise assessment', function (bool $valid): void {
    $url = RecaptchaVerifier::assessmentUrl('test-project');

    Http::fake([
        $url . '?*' => Http::response(['tokenProperties' => ['valid' => $valid]]),
    ]);

    $field = Recaptcha::make('g-recaptcha-response');

    $validator = Validator::make(
        [$field->getName() => 'test-token'],
        [$field->getName() => $field->getValidationRules()],
    );

    expect($validator->passes())->toBe($valid)
        ->and($validator->errors()->get($field->getName()))->toBe(
            $valid ? [] : [__('filament-recaptcha::validation.failed')],
        );

    Http::assertSent(fn(Request $request): bool => $request->method() === 'POST'
        && str_starts_with($request->url(), $url . '?')
        && $request->toPsrRequest()->getHeaderLine('X-Goog-Api-Key') === 'test-api-key'
        && $request['event']['token'] === 'test-token'
        && $request['event']['siteKey'] === 'test-site-key');
})->with([
    'accepted token' => [true],
    'rejected token' => [false],
]);

it('uses the configured widget options by default', function (): void {
    config([
        'filament-recaptcha.theme' => 'light',
        'filament-recaptcha.language' => 'en-US',
        'filament-recaptcha.reset_event' => 'panel-recaptcha-reset',
    ]);

    expect(Recaptcha::make('g-recaptcha-response'))
        ->getSiteKey()->toBe('test-site-key')
        ->getTheme()->toBe('light')
        ->getLanguage()->toBe('en-US')
        ->getResetEvent()->toBe('panel-recaptcha-reset')
        ->isVisible()->toBeTrue()
        ->isRequired()->toBeTrue();
});

it('allows widget options to be overridden on the field', function (): void {
    config([
        'filament-recaptcha.theme' => 'light',
        'filament-recaptcha.language' => 'en-US',
        'filament-recaptcha.reset_event' => 'panel-recaptcha-reset',
    ]);

    $field = Recaptcha::make('g-recaptcha-response')
        ->theme('dark')
        ->language(fn(): string => 'ru')
        ->resetEvent('custom-reset');

    expect($field)
        ->getTheme()->toBe('dark')
        ->getLanguage()->toBe('ru')
        ->getResetEvent()->toBe('custom-reset');
});

it('hides the field and makes it optional when reCAPTCHA is not configured', function (): void {
    config([
        'filament-recaptcha.project_id' => null,
        'filament-recaptcha.api_key' => null,
    ]);

    expect(Recaptcha::make('g-recaptcha-response'))
        ->isHidden()->toBeTrue()
        ->isRequired()->toBeFalse();
});
