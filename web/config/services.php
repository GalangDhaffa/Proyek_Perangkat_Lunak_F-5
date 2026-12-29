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

    'f4' => [
        'base_url' => env('F4_BASE_URL', 'http://localhost:3000'),
        'token' => env('F4_TOKEN', 'token-uji-f5'),
        'timeout' => (int) env('F4_TIMEOUT', 5),
        'connect_timeout' => (int) env('F4_CONNECT_TIMEOUT', 3),
    ],

    'f1' => [
        'auth_mode' => env('F1_AUTH_MODE', 'mock'),
        'base_url' => env('F1_BASE_URL', 'http://localhost:4100'),
        'verify_path' => env('F1_VERIFY_PATH', '/api/v1/auth/verify-token'),
        'verify_method' => env('F1_VERIFY_METHOD', 'post'),
    ],

    'f2' => [
        'sdm_mode' => env('F2_SDM_MODE', 'mock'),
        'base_url' => env('F2_BASE_URL', 'http://localhost:8080'),
        'sdm_path' => env('F2_SDM_PATH', '/api/v1/sdm'),
        'token' => env('F2_TOKEN', ''),
    ],

    'f3' => [
        'base_url' => env('F3_BASE_URL', 'http://127.0.0.1:8084'),
        'token' => env('F3_TOKEN', 'mock-payroll'),
        'timeout' => (int) env('F3_TIMEOUT', 5),
        'connect_timeout' => (int) env('F3_CONNECT_TIMEOUT', 3),
    ],

];
