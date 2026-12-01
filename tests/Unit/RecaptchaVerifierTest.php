<?php

use Altrntv\FilamentRecaptcha\Http\RecaptchaVerifier;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const RECAPTCHA_ASSESSMENT_URL = 'https://recaptchaenterprise.googleapis.com/v1/projects/test-project/assessments';

beforeEach(function (): void {
    config([
        'filament-recaptcha.project_id' => 'test-project',
        'filament-recaptcha.api_key' => 'test-api-key',
        'filament-recaptcha.site_key' => 'test-site-key',
    ]);

    Http::preventStrayRequests();
});

it('sends an Enterprise assessment and returns success for a valid token', function (): void {
    request()->headers->set('User-Agent', 'Test Browser');
    config([
        'filament-recaptcha.connect_timeout' => 3,
        'filament-recaptcha.timeout' => 7,
    ]);

    Http::fake([
        RECAPTCHA_ASSESSMENT_URL . '?*' => function (Request $request, array $options) {
            expect($options['laravel_data'])->toBe([])
                ->and($options['connect_timeout'])->toBe(3)
                ->and($options['timeout'])->toEqual(7);

            return Http::response(['tokenProperties' => ['valid' => true]]);
        },
    ]);

    expect(app(RecaptchaVerifier::class)->verify('valid-token', '127.0.0.1'))
        ->toBe(['success' => true]);

    Http::assertSent(fn(Request $request): bool => $request->method() === 'POST'
        && str_starts_with($request->url(), RECAPTCHA_ASSESSMENT_URL . '?')
        && $request->toPsrRequest()->getHeaderLine('X-Goog-Api-Key') === 'test-api-key'
        && $request['event'] == [
            'token' => 'valid-token',
            'siteKey' => 'test-site-key',
            'userIpAddress' => '127.0.0.1',
            'userAgent' => 'Test Browser',
        ]);
    Http::assertSentCount(1);
});

it('returns failure when the assessment does not confirm the token', function (array $assessment): void {
    Http::fake([
        RECAPTCHA_ASSESSMENT_URL . '?*' => Http::response($assessment),
    ]);

    expect(app(RecaptchaVerifier::class)->verify('used-token'))
        ->toBe(['success' => false]);

    Http::assertSentCount(1);
})->with([
    'invalid token' => [['tokenProperties' => ['valid' => false]]],
    'missing token properties' => [['name' => 'projects/test-project/assessments/test-assessment']],
]);

it('rejects a blank token without sending an assessment', function (?string $token): void {
    Http::fake([]);

    expect(app(RecaptchaVerifier::class)->verify($token))
        ->toBe(['success' => false, 'error-codes' => ['missing-input-response']]);

    Http::assertNothingSent();
})->with([
    'missing token' => [null],
    'empty token' => [''],
    'whitespace token' => [' '],
]);

it('skips verification when reCAPTCHA is not configured', function (): void {
    config([
        'filament-recaptcha.project_id' => null,
        'filament-recaptcha.api_key' => null,
    ]);

    Http::fake([]);

    $verifier = app(RecaptchaVerifier::class);

    expect($verifier->isConfigured())->toBeFalse()
        ->and($verifier->verify('any-token'))->toBe(['success' => true]);

    Http::assertNothingSent();
});

it('returns an internal error for incomplete configuration', function (string $key): void {
    config(["filament-recaptcha.{$key}" => null]);

    Http::fake([]);

    expect(app(RecaptchaVerifier::class)->verify('test-token'))
        ->toBe(['success' => false, 'error-codes' => ['internal-error']]);

    Http::assertNothingSent();
})->with(['project_id', 'api_key', 'site_key']);

it('returns an internal error when the assessment endpoint responds with an HTTP error', function (): void {
    Http::fake([
        RECAPTCHA_ASSESSMENT_URL . '?*' => Http::response(['error' => ['code' => 503, 'status' => 'UNAVAILABLE', 'message' => 'Unavailable']], 503),
    ]);

    expect(app(RecaptchaVerifier::class)->verify('test-token'))
        ->toBe(['success' => false, 'error-codes' => ['internal-error']]);

    Http::assertSentCount(1);
});

it('returns an internal error when the assessment connection fails', function (): void {
    Http::fake([
        RECAPTCHA_ASSESSMENT_URL . '?*' => Http::failedConnection(),
    ]);

    expect(app(RecaptchaVerifier::class)->verify('test-token'))
        ->toBe(['success' => false, 'error-codes' => ['internal-error']]);
});
