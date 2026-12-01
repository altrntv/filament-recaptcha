<?php

namespace Altrntv\FilamentRecaptcha\Testing;

use Google\Auth\HttpHandler\HttpHandlerFactory;
use Google\Cloud\RecaptchaEnterprise\V1\Client\RecaptchaEnterpriseServiceClient;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\RequestInterface;

class FakesAssessmentTransport
{
    public static function install(): void
    {
        app()->bind(RecaptchaEnterpriseServiceClient::class, function ($app, array $parameters): RecaptchaEnterpriseServiceClient {
            $handler = HttpHandlerFactory::build(Http::buildClient(), logger: false);

            return new RecaptchaEnterpriseServiceClient($parameters['options'] + [
                'transportConfig' => [
                    'rest' => [
                        'httpHandler' => static fn(RequestInterface $request, array $options) => $handler->async($request, $options + [
                            // Laravel's HTTP fakes expect the options normally supplied by PendingRequest.
                            'laravel_data' => [],
                            'on_stats' => static function (): void {},
                        ]),
                    ],
                ],
            ]);
        });
    }
}
