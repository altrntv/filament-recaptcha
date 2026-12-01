<?php

namespace Altrntv\FilamentRecaptcha\Testing;

use Altrntv\FilamentRecaptcha\Forms\Components\Recaptcha;
use Altrntv\FilamentRecaptcha\Http\RecaptchaVerifier;
use Closure;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\Assert;
use Livewire\Features\SupportTesting\Testable;

/**
 * Livewire test helpers using a fake assessment response.
 *
 * @method HasSchemas instance()
 *
 * @mixin Testable
 */
class TestsRecaptcha
{
    public const PASSING_SITE_KEY = '1x00000000000000000000AA';

    public const PASSING_API_KEY = '1x0000000000000000000000000000000AA';

    public const PROJECT_ID = 'test-project';

    public const BLOCKING_API_KEY = '2x0000000000000000000000000000000AA';

    public const DUMMY_TOKEN = 'XXXX.DUMMY.TOKEN.XXXX';

    /**
     * Make the next Recaptcha verification pass.
     */
    public function passRecaptcha(): Closure
    {
        $fakeAssessment = $this->fakeAssessment(...);

        return function (string $schema = 'form') use ($fakeAssessment): static {
            $fakeAssessment(true);

            /** @phpstan-ignore-next-line */
            $this->set($this->getRecaptchaComponent($schema)->getStatePath(), TestsRecaptcha::DUMMY_TOKEN);

            return $this;
        };
    }

    /**
     * Make the next Recaptcha verification fail.
     */
    public function failRecaptcha(): Closure
    {
        $fakeAssessment = $this->fakeAssessment(...);

        return function (string $schema = 'form') use ($fakeAssessment): static {
            $fakeAssessment(false);

            /** @phpstan-ignore-next-line */
            $this->set($this->getRecaptchaComponent($schema)->getStatePath(), TestsRecaptcha::DUMMY_TOKEN);

            return $this;
        };
    }

    /**
     * Calls the action with a passing token and asserts Recaptcha did not stop it.
     */
    public function assertRecaptchaAllows(): Closure
    {
        return function (string $method, array $parameters = [], string $schema = 'form'): static {
            /** @phpstan-ignore-next-line */
            $this->passRecaptcha($schema)->assertRecaptchaActive($schema);

            /** @phpstan-ignore-next-line */
            $statePath = $this->getRecaptchaComponent($schema)->getStatePath();

            $this->call($method, ...$parameters)->assertHasNoErrors([$statePath]);

            return $this;
        };
    }

    /**
     * Calls the action with a failing token and asserts Recaptcha stopped it.
     */
    public function assertRecaptchaBlocks(): Closure
    {
        return function (string $method, array $parameters = [], string $schema = 'form'): static {
            /** @phpstan-ignore-next-line */
            $this->failRecaptcha($schema)->assertRecaptchaActive($schema);

            /** @phpstan-ignore-next-line */
            $statePath = $this->getRecaptchaComponent($schema)->getStatePath();

            $this->call($method, ...$parameters)->assertHasErrors([$statePath]);

            return $this;
        };
    }

    /**
     * Asserts the form shows the widget and will verify its token on submit.
     */
    public function assertRecaptchaActive(): Closure
    {
        return function (string $schema = 'form'): static {
            /** @phpstan-ignore-next-line */
            $component = $this->getRecaptchaComponent($schema);

            Assert::assertFalse(
                $component->isHidden(),
                "Recaptcha in the [{$schema}] schema of [" . $this->instance()::class . '] is not active.',
            );

            return $this;
        };
    }

    /**
     * Asserts the form neither shows the widget nor verifies a token — either
     * it has no Recaptcha component, or the component is hidden.
     */
    public function assertRecaptchaInactive(): Closure
    {
        return function (string $schema = 'form'): static {
            /** @phpstan-ignore-next-line */
            $component = $this->findRecaptchaComponent($schema);

            Assert::assertTrue(
                $component?->isHidden() ?? true,
                "Recaptcha in the [{$schema}] schema of [" . $this->instance()::class . '] is active.',
            );

            return $this;
        };
    }

    private function fakeAssessment(bool $valid): void
    {
        $project = $valid ? 'test-recaptcha-valid' : 'test-recaptcha-invalid';

        config([
            'filament-recaptcha.site_key' => 'test-site-key',
            'filament-recaptcha.project_id' => $project,
            'filament-recaptcha.api_key' => 'test-api-key',
        ]);

        FakesAssessmentTransport::install();

        Http::fake([
            RecaptchaVerifier::assessmentUrl($project) . '?*' => Http::response([
                'tokenProperties' => ['valid' => $valid],
            ]),
        ]);
    }

    protected function getRecaptchaComponent(): Closure
    {
        return function (string $schema): Recaptcha {
            /** @phpstan-ignore-next-line */
            $component = $this->findRecaptchaComponent($schema);

            Assert::assertNotNull(
                $component,
                "The [{$schema}] schema of [" . $this->instance()::class . '] has no Recaptcha component.',
            );

            return $component;
        };
    }

    protected function findRecaptchaComponent(): Closure
    {
        return function (string $schema): ?Recaptcha {
            /** @var ?Recaptcha $component */
            $component = $this->instance()->getSchema($schema)?->getComponent(
                fn(mixed $component): bool => $component instanceof Recaptcha,
                withActions: false,
                withHidden: true,
            );

            return $component;
        };
    }
}
