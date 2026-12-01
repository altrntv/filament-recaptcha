<?php

namespace Altrntv\FilamentRecaptcha\Tests;

use Altrntv\FilamentRecaptcha\FilamentRecaptchaServiceProvider;
use Altrntv\FilamentRecaptcha\Testing\FakesAssessmentTransport;
use ErrorException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    use LazilyRefreshDatabase;
    use WithWorkbench;

    protected function setUp(): void
    {
        parent::setUp();

        FakesAssessmentTransport::install();

        // Laravel only logs deprecations. Fail the test when the package's OWN
        // code triggers one, so it is fixed before the next PHP / Laravel /
        // Filament release turns it into an error.
        $sourcePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR;

        $previousHandler = set_error_handler(function (int $level, string $message, string $file = '', int $line = 0) use (&$previousHandler, $sourcePath): bool {
            if (in_array($level, [E_DEPRECATED, E_USER_DEPRECATED], true) && str_starts_with($file, $sourcePath)) {
                throw new ErrorException($message, 0, $level, $file, $line);
            }

            return $previousHandler && (bool) $previousHandler($level, $message, $file, $line);
        });
    }

    protected function tearDown(): void
    {
        restore_error_handler();

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [
            FilamentRecaptchaServiceProvider::class,
        ];
    }

    public function getEnvironmentSetUp($app): void
    {
        $app['config']->set('filament-recaptcha.site_key', 'test-site-key');
        $app['config']->set('filament-recaptcha.api_key', 'test-api-key');
    }
}
