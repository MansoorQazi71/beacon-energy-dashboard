<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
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

    'openweather' => [
        'key' => env('OPENWEATHER_API_KEY'),
        'base_url' => env('OPENWEATHER_BASE_URL', 'https://api.openweathermap.org/data/2.5'),
        'cities' => env('OPENWEATHER_CITIES', 'London,New York,Tokyo'),
    ],

    'exchangerate' => [
        'key' => env('EXCHANGERATE_API_KEY'),
        'base_url' => env('EXCHANGERATE_BASE_URL', 'https://v6.exchangerate-api.com/v6'),
        'base_currency' => env('EXCHANGERATE_BASE_CURRENCY', 'USD'),
        'targets' => env('EXCHANGERATE_TARGETS', 'EUR,GBP,JPY,PKR,AED'),
    ],

];
