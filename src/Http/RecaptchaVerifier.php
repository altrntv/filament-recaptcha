<?php

namespace Altrntv\FilamentRecaptcha\Http;

use Illuminate\Http\Client\ConnectionException;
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

        $event = array_filter([
            'token' => $token,
            'siteKey' => $siteKey,
            'userIpAddress' => $remoteIp,
            'userAgent' => request()->userAgent(),
        ], filled(...));

        try {
            $response = Http::acceptJson()
                ->withHeaders(['X-Goog-Api-Key' => $apiKey])
                ->connectTimeout((int) config('filament-recaptcha.connect_timeout'))
                ->timeout((int) config('filament-recaptcha.timeout'))
                ->post(self::assessmentUrl($project), ['event' => $event]);
        } catch (ConnectionException) {
            Log::warning('Could not connect to reCAPTCHA Enterprise.');

            return ['success' => false, 'error-codes' => ['internal-error']];
        }

        if (!$response->successful()) {
            Log::warning('reCAPTCHA Enterprise rejected the assessment request.', [
                'http_status' => $response->status(),
            ]);

            return ['success' => false, 'error-codes' => ['internal-error']];
        }

        return [
            'success' => $response->json('tokenProperties.valid') === true,
        ];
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
