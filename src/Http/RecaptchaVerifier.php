<?php

namespace Altrntv\FilamentRecaptcha\Http;

use Google\ApiCore\ApiException;
use Google\ApiCore\ValidationException;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use Google\Cloud\RecaptchaEnterprise\V1\Assessment;
use Google\Cloud\RecaptchaEnterprise\V1\Client\RecaptchaEnterpriseServiceClient;
use Google\Cloud\RecaptchaEnterprise\V1\CreateAssessmentRequest;
use Google\Cloud\RecaptchaEnterprise\V1\Event;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecaptchaVerifier
{
    /** @return array{success: bool, error-codes?: list<string>} */
    public function verify(?string $token, ?string $remoteIp = null): array
    {
        if (!$this->isConfigured()) {
            return ['success' => true];
        }

        if (blank($token)) {
            return ['success' => false, 'error-codes' => ['missing-input-response']];
        }

        $project = config('filament-recaptcha.project_id');
        $apiKey = config('filament-recaptcha.api_key');
        $siteKey = $this->siteKey();

        $missing = array_keys(array_filter([
            'RECAPTCHA_PROJECT_ID' => $project,
            'RECAPTCHA_API_KEY' => $apiKey,
            'RECAPTCHA_SITE_KEY' => $siteKey,
        ], blank(...)));

        if ($missing !== []) {
            Log::warning('reCAPTCHA Enterprise configuration is incomplete.', ['missing' => $missing]);

            return ['success' => false, 'error-codes' => ['internal-error']];
        }

        $event = (new Event)
            ->setSiteKey($siteKey)
            ->setToken($token);

        if (filled($remoteIp)) {
            $event->setUserIpAddress($remoteIp);
        }

        $userAgent = request()->userAgent();

        if (filled($userAgent)) {
            $event->setUserAgent($userAgent);
        }

        $client = null;

        try {
            // Use Laravel's HTTP handler stack so assessments also respect application HTTP fakes.
            $client = new RecaptchaEnterpriseServiceClient([
                'apiKey' => $apiKey,
                'transport' => 'rest',
                'disableRetries' => true,
                'logger' => false,
                'transportConfig' => [
                    'rest' => [
                        'httpHandler' => [HttpHandlerFactory::build(Http::buildClient(), logger: false), 'async'],
                    ],
                ],
            ]);

            $request = (new CreateAssessmentRequest)
                ->setParent(RecaptchaEnterpriseServiceClient::projectName($project))
                ->setAssessment((new Assessment)->setEvent($event));

            $response = $client->createAssessment($request, [
                'timeoutMillis' => (int) config('filament-recaptcha.timeout') * 1000,
                'transportOptions' => [
                    'restOptions' => [
                        'connect_timeout' => (int) config('filament-recaptcha.connect_timeout'),
                        // Older Laravel middleware expects this option and reads JSON from the request body.
                        'laravel_data' => [],
                    ],
                ],
            ]);

            return ['success' => $response->getTokenProperties()?->getValid() === true];
        } catch (ApiException $exception) {
            Log::warning('reCAPTCHA Enterprise assessment failed.', ['status' => $exception->getStatus()]);
        } catch (ConnectException) {
            Log::warning('Could not connect to reCAPTCHA Enterprise.');
        } catch (ValidationException) {
            Log::warning('Could not configure the reCAPTCHA Enterprise assessment.');
        } finally {
            $client?->close();
        }

        return ['success' => false, 'error-codes' => ['internal-error']];
    }

    public static function assessmentUrl(string $project): string
    {
        return 'https://recaptchaenterprise.googleapis.com/v1/projects/' . rawurlencode($project) . '/assessments';
    }

    public function isConfigured(): bool
    {
        return filled(config('filament-recaptcha.project_id'))
            || filled(config('filament-recaptcha.api_key'));
    }

    public function siteKey(): ?string
    {
        return config('filament-recaptcha.site_key');
    }
}
