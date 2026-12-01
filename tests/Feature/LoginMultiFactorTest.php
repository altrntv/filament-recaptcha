<?php

use Altrntv\FilamentRecaptcha\Http\RecaptchaVerifier;
use Altrntv\FilamentRecaptcha\Pages\Auth\Login;
use Altrntv\FilamentRecaptcha\Tests\Fixtures\CodeMultiFactorProvider;
use Altrntv\FilamentRecaptcha\Tests\Fixtures\CustomLogin;
use Filament\Facades\Filament;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Filament::getCurrentPanel()->multiFactorAuthentication(new CodeMultiFactorProvider);

    config([
        'filament-recaptcha.site_key' => 'test-site-key',
        'filament-recaptcha.project_id' => 'test-project',
        'filament-recaptcha.api_key' => 'test-api-key',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        RecaptchaVerifier::assessmentUrl('test-project') . '?*' => function (Request $request) {
            static $verifiedTokens = [];

            $token = $request['event']['token'];
            $valid = !in_array($token, $verifiedTokens, true);
            $verifiedTokens[] = $token;

            return Http::response(['tokenProperties' => ['valid' => $valid]]);
        },
    ]);
});

dataset('login pages', [
    'packaged page' => [Login::class],
    'custom page using the trait' => [CustomLogin::class],
]);

it('completes multi-factor authentication without verifying the token twice', function (string $page): void {
    $user = $this->createUser();

    $login = livewire($page)
        ->assertSeeHtml('fi-fo-recaptcha')
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->set('data.g-recaptcha-response', 'token-1')
        ->call('authenticate')
        ->assertHasNoErrors()
        ->assertNotSet('userUndertakingMultiFactorAuthentication', null)
        ->assertDontSeeHtml('fi-fo-recaptcha');

    assertGuest();
    Http::assertSentCount(1);

    $login->set('data.multiFactor.code.code', CodeMultiFactorProvider::CODE)
        ->call('authenticate')
        ->assertHasNoErrors();

    assertAuthenticatedAs($user);
    Http::assertSentCount(1);
})->with('login pages');

it('requires reCAPTCHA before the multi-factor challenge', function (string $page): void {
    $user = $this->createUser();

    livewire($page)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertHasErrors(['data.g-recaptcha-response'])
        ->assertSet('userUndertakingMultiFactorAuthentication', null);

    assertGuest();
    Http::assertNothingSent();
})->with('login pages');

it('requires reCAPTCHA again when the user changes accounts during the challenge', function (string $page): void {
    $user = $this->createUser();
    $otherUser = $this->createUser('john@example.com');

    livewire($page)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->set('data.g-recaptcha-response', 'token-1')
        ->call('authenticate')
        ->assertHasNoErrors()
        ->assertNotSet('userUndertakingMultiFactorAuthentication', null)
        ->set('data.email', $otherUser->email)
        ->set('data.g-recaptcha-response', null)
        ->call('authenticate')
        ->assertHasErrors(['data.g-recaptcha-response']);

    assertGuest();
    Http::assertSentCount(1);
})->with('login pages');
