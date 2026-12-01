<?php

use Altrntv\FilamentRecaptcha\Http\RecaptchaVerifier;
use Altrntv\FilamentRecaptcha\Testing\TestsRecaptcha;
use Altrntv\FilamentRecaptcha\Tests\Fixtures\User;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Js;

const RECAPTCHA_TOKEN_SCRIPT = <<<'JS'
    window.Livewire?.first()?.$get(document.querySelector('.fi-fo-recaptcha')?.dataset.statePath)
    JS;

const RECAPTCHA_THEME_SCRIPT = <<<'JS'
    window.Alpine?.$data(document.querySelector('.fi-fo-recaptcha'))?.renderedTheme
    JS;

beforeEach(function (): void {
    $this->artisan('filament:assets');

    config([
        'filament-recaptcha.site_key' => 'test-site-key',
        'filament-recaptcha.api_key' => 'test-api-key',
        'filament-recaptcha.project_id' => TestsRecaptcha::PROJECT_ID,
    ]);

    // Supply the Enterprise API before Alpine initializes the widget.
    $token = Js::from(TestsRecaptcha::DUMMY_TOKEN);
    FilamentView::registerRenderHook(PanelsRenderHook::HEAD_START, fn(): string => <<<HTML
        <script>
            window.grecaptcha = {
                enterprise: {
                    render(container, options) {
                        queueMicrotask(() => options.callback({$token}));
                        return 0;
                    },
                    reset() {},
                },
            };
            window.filamentRecaptchaReady = Promise.resolve();
        </script>
        HTML);

    Http::preventStrayRequests();
});

function fakeWidgetAssessment(bool $valid): void
{
    Http::fake([
        RecaptchaVerifier::assessmentUrl(TestsRecaptcha::PROJECT_ID) . '?*' => fn(Request $request) => Http::response([
            'tokenProperties' => [
                'valid' => $valid && $request['event']['token'] === TestsRecaptcha::DUMMY_TOKEN,
            ],
        ]),
    ]);
}

it('logs the user in through reCAPTCHA', function (): void {
    fakeWidgetAssessment(true);

    $this->createUser();

    visit('/admin/login')
        ->assertScript(RECAPTCHA_TOKEN_SCRIPT, TestsRecaptcha::DUMMY_TOKEN)
        ->fill('[id="form.email"]', 'admin@admin.com')
        ->fill('[id="form.password"]', 'password')
        ->submit()
        ->assertSee('Dashboard')
        ->assertPathIs('/admin')
        ->assertNotPresent('.fi-fo-recaptcha')
        ->assertNoJavaScriptErrors();

    Http::assertSentCount(1);
});

it('shows the error and keeps the user out when the server rejects the token', function (): void {
    fakeWidgetAssessment(false);

    $this->createUser();

    visit('/admin/login')
        ->assertScript(RECAPTCHA_TOKEN_SCRIPT, TestsRecaptcha::DUMMY_TOKEN)
        ->fill('[id="form.email"]', 'admin@admin.com')
        ->fill('[id="form.password"]', 'password')
        ->submit()
        ->assertSee(__('filament-recaptcha::validation.failed'))
        ->assertPathIs('/admin/login')
        ->assertPresent('.fi-fo-recaptcha')
        ->assertScript(RECAPTCHA_TOKEN_SCRIPT, null)
        ->assertNoJavaScriptErrors();

    Http::assertSent(fn(Request $request): bool => $request['event']['token'] === TestsRecaptcha::DUMMY_TOKEN);
});

it('registers the user through reCAPTCHA', function (): void {
    fakeWidgetAssessment(true);

    visit('/admin/register')
        ->assertScript(RECAPTCHA_TOKEN_SCRIPT, TestsRecaptcha::DUMMY_TOKEN)
        ->fill('[id="form.name"]', 'admin')
        ->fill('[id="form.email"]', 'admin@admin.com')
        ->fill('[id="form.password"]', 'password')
        ->fill('[id="form.passwordConfirmation"]', 'password')
        ->submit()
        ->assertSee('Dashboard')
        ->assertPathIs('/admin')
        ->assertNoJavaScriptErrors();

    Http::assertSentCount(1);
    expect(User::where('email', 'admin@admin.com')->exists())->toBeTrue();
});

it('follows the panel theme instead of the operating system', function (): void {
    $page = visit('/admin/login')
        ->inDarkMode()
        ->assertScript(RECAPTCHA_THEME_SCRIPT, 'dark')
        ->assertScript(RECAPTCHA_TOKEN_SCRIPT, TestsRecaptcha::DUMMY_TOKEN);

    $page->script("window.dispatchEvent(new CustomEvent('theme-changed', { detail: 'light' }))");

    $page->assertScript(RECAPTCHA_THEME_SCRIPT, 'light')
        ->assertScript(RECAPTCHA_TOKEN_SCRIPT, TestsRecaptcha::DUMMY_TOKEN);

    $page->script('location.reload()');

    $page->assertScript(RECAPTCHA_THEME_SCRIPT, 'light')
        ->assertScript(RECAPTCHA_TOKEN_SCRIPT, TestsRecaptcha::DUMMY_TOKEN)
        ->assertNoJavaScriptErrors();
});
