<?php

use Altrntv\FilamentRecaptcha\Pages\Auth\Login;
use Altrntv\FilamentRecaptcha\Pages\Auth\PasswordReset\RequestPasswordReset;
use Altrntv\FilamentRecaptcha\Pages\Auth\Register;
use Altrntv\FilamentRecaptcha\Tests\Fixtures\CodeMultiFactorProvider;
use Altrntv\FilamentRecaptcha\Tests\Fixtures\User;
use Filament\Auth\Pages\Login as FilamentLogin;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\AssertionFailedError;

use function Pest\Laravel\assertGuest;
use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

dataset('protected pages', [
    'login' => [Login::class, 'authenticate', [
        'data.email' => 'jane@example.com',
        'data.password' => 'password',
    ]],
    'registration' => [Register::class, 'register', [
        'data.name' => 'Jane',
        'data.email' => 'jane@example.com',
        'data.password' => 'password',
        'data.passwordConfirmation' => 'password',
    ]],
    'password reset request' => [RequestPasswordReset::class, 'request', [
        'data.email' => 'jane@example.com',
    ]],
]);

it('blocks each protected page', function (string $page, string $method, array $data): void {
    livewire($page)
        ->assertRecaptchaActive()
        ->set($data)
        ->assertRecaptchaBlocks($method);

    Http::assertSentCount(1);
})->with('protected pages');

it('allows each protected page', function (string $page, string $method, array $data): void {
    livewire($page)
        ->set($data)
        ->assertRecaptchaAllows($method);

    Http::assertSentCount(1);
})->with('protected pages');

it('lets an allowed login reach the multi-factor challenge', function (): void {
    Filament::getCurrentPanel()->multiFactorAuthentication(new CodeMultiFactorProvider);

    $this->createUser();

    livewire(Login::class)
        ->set('data.email', 'admin@admin.com')
        ->set('data.password', 'password')
        ->assertRecaptchaAllows('authenticate')
        ->assertNotSet('userUndertakingMultiFactorAuthentication', null)
        ->assertRecaptchaInactive();
});

it('reports only the reCAPTCHA error when a blocked login has an incorrect password', function (): void {
    $this->createUser();

    livewire(Login::class)
        ->set('data.email', 'admin@admin.com')
        ->set('data.password', 'incorrect-password')
        ->assertRecaptchaBlocks('authenticate')
        ->assertHasNoErrors(['data.email', 'data.password']);

    assertGuest();
});

it('lets the registration through with passRecaptcha()', function (): void {
    livewire(Register::class)
        ->set('data.name', 'Jane')
        ->set('data.email', 'admin@admin.com')
        ->set('data.password', 'password')
        ->set('data.passwordConfirmation', 'password')
        ->passRecaptcha()
        ->call('register')
        ->assertHasNoErrors();

    expect(User::where('email', 'admin@admin.com')->exists())->toBeTrue();
});

it('stops the login with failRecaptcha()', function (): void {
    $this->createUser();

    livewire(Login::class)
        ->set('data.email', 'admin@admin.com')
        ->set('data.password', 'password')
        ->failRecaptcha()
        ->call('authenticate')
        ->assertHasErrors(['data.g-recaptcha-response'])
        ->assertSet('userUndertakingMultiFactorAuthentication', null);
});

it('is inactive without keys', function (): void {
    config([
        'filament-recaptcha.project_id' => null,
        'filament-recaptcha.api_key' => null,
    ]);

    livewire(Login::class)->assertRecaptchaInactive();
});

it('is inactive on a page without it', function (): void {
    livewire(FilamentLogin::class)->assertRecaptchaInactive();
});

it('fails the blocks assertion on a page without Recaptcha', function (): void {
    livewire(FilamentLogin::class)->assertRecaptchaBlocks('authenticate');
})->throws(AssertionFailedError::class);

it('fails the active assertion when Recaptcha is inactive', function (): void {
    config([
        'filament-recaptcha.project_id' => null,
        'filament-recaptcha.api_key' => null,
    ]);

    livewire(Login::class)->assertRecaptchaActive();
})->throws(AssertionFailedError::class);
