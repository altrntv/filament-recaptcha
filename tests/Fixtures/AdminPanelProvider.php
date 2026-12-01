<?php

namespace Altrntv\FilamentRecaptcha\Tests\Fixtures;

use Altrntv\FilamentRecaptcha\RecaptchaPlugin;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->default()
            ->pages([Dashboard::class])
            ->login()
            ->registration()
            ->passwordReset()
            ->plugin(
                RecaptchaPlugin::make()
                    ->protectRegistration()
                    ->protectPasswordReset(),
            );
    }
}
