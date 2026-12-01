<?php

declare(strict_types=1);

namespace Altrntv\FilamentRecaptcha;

use Altrntv\FilamentRecaptcha\Testing\TestsRecaptcha;
use Livewire\Features\SupportTesting\Testable;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentRecaptchaServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filament-recaptcha';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile('filament-recaptcha')
            ->hasViews('filament-recaptcha')
            ->hasTranslations();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(RecaptchaPlugin::class);
    }

    public function packageBooted(): void
    {
        Testable::mixin(new TestsRecaptcha);
    }
}
