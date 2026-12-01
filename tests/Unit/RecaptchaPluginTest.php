<?php

use Altrntv\FilamentRecaptcha\Pages\Auth\Login;
use Altrntv\FilamentRecaptcha\Pages\Auth\PasswordReset\RequestPasswordReset;
use Altrntv\FilamentRecaptcha\Pages\Auth\Register;
use Altrntv\FilamentRecaptcha\RecaptchaPlugin;
use Filament\Panel;

function authPanel(): Panel
{
    return Panel::make()
        ->id('admin')
        ->path('admin')
        ->login()
        ->registration()
        ->passwordReset();
}

it('protects only login by default', function (): void {
    expect(RecaptchaPlugin::make())
        ->getId()->toBe('filament-recaptcha')
        ->shouldProtectLogin()->toBeTrue()
        ->shouldProtectRegistration()->toBeFalse()
        ->shouldProtectPasswordReset()->toBeFalse()
        ->isEnabled()->toBeTrue();
});

it('is configured fluently', function (): void {
    $plugin = RecaptchaPlugin::make()
        ->protectLogin(false)
        ->protectRegistration()
        ->protectPasswordReset()
        ->theme('dark')
        ->language('en')
        ->enabled(fn (): bool => true);

    expect($plugin)
        ->shouldProtectLogin()->toBeFalse()
        ->shouldProtectRegistration()->toBeTrue()
        ->shouldProtectPasswordReset()->toBeTrue()
        ->getTheme()->toBe('dark')
        ->getLanguage()->toBe('en')
        ->isEnabled()->toBeTrue();
});

it('swaps the auth pages on register', function (): void {
    $panel = authPanel();

    RecaptchaPlugin::make()
        ->protectRegistration()
        ->protectPasswordReset()
        ->register($panel);

    expect($panel)
        ->getLoginRouteAction()->toBe(Login::class)
        ->getRegistrationRouteAction()->toBe(Register::class)
        ->getRequestPasswordResetRouteAction()->toBe(RequestPasswordReset::class);
});

it('protects each auth page independently', function (bool $login, bool $registration, bool $passwordReset): void {
    $panel = authPanel();

    RecaptchaPlugin::make()
        ->protectLogin($login)
        ->protectRegistration($registration)
        ->protectPasswordReset($passwordReset)
        ->register($panel);

    expect($panel->getLoginRouteAction() === Login::class)->toBe($login)
        ->and($panel->getRegistrationRouteAction() === Register::class)->toBe($registration)
        ->and($panel->getRequestPasswordResetRouteAction() === RequestPasswordReset::class)->toBe($passwordReset);
})->with([
    'login only' => [true, false, false],
    'registration only' => [false, true, false],
    'password reset only' => [false, false, true],
]);

it('skips the swap when protection is disabled', function (): void {
    $panel = Panel::make()
        ->id('admin')
        ->path('admin')
        ->login();

    RecaptchaPlugin::make()
        ->protectLogin(false)
        ->register($panel);

    expect($panel->getLoginRouteAction())->not->toBe(Login::class);
});
