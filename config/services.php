<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    'github' => [
        'client_id' => env('GITHUB_CLIENT_ID'),
        'client_secret' => env('GITHUB_CLIENT_SECRET'),
        'redirect' => env('GITHUB_REDIRECT_URI', '/auth/github/callback'),
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),

        'kavenegar' => [
            'api_key' => env('KAVENEGAR_API_KEY'),
            'templates' => [
                'login' => env('KAVENEGAR_TEMPLATE_LOGIN', env('KAVENEGAR_TEMPLATE')),
                'verify_phone' => env('KAVENEGAR_TEMPLATE_VERIFY_PHONE', env('KAVENEGAR_TEMPLATE')),
                'reset_password' => env('KAVENEGAR_TEMPLATE_RESET_PASSWORD', env('KAVENEGAR_TEMPLATE')),
            ],
        ],
    ],

    'shahkar' => [
        'driver' => env('SHAHKAR_DRIVER', 'fake'),
        'fake_answer' => (bool) env('SHAHKAR_FAKE_ANSWER', true),
    ],

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
        'url' => env('RECAPTCHA_URL', 'https://www.google.com/recaptcha'),
    ],

];
