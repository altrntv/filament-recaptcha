<?php

return [
    'site_key' => env('RECAPTCHA_SITE_KEY'),
    'project_id' => env('RECAPTCHA_PROJECT_ID'),
    'api_key' => env('RECAPTCHA_API_KEY'),
    'theme' => env('RECAPTCHA_THEME', 'auto'),
    'language' => env('RECAPTCHA_LANGUAGE'),
    'reset_event' => env('RECAPTCHA_RESET_EVENT', 'recaptcha-reset'),
];
