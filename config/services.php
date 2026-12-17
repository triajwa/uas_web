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

    'nominatim' => [
        'base_url' => env('NOMINATIM_BASE_URL', 'https://nominatim.openstreetmap.org'),
        'user_agent' => env('NOMINATIM_USER_AGENT', 'CargoTrace-UAS-Project/1.0'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 5),
    ],

    'open_meteo' => [
        'base_url' => env('OPEN_METEO_BASE_URL', 'https://api.open-meteo.com/v1'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 5),
    ],

    'frankfurter' => [
        'base_url' => env('CURRENCY_API_BASE_URL', 'https://api.frankfurter.dev/v1'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 5),
    ],

    'news' => [
        'base_url' => env('NEWS_API_BASE_URL', 'https://news.google.com/rss'),
        'default_query' => env('NEWS_DEFAULT_QUERY', 'logistik pelabuhan pengiriman kargo'),
        'language' => env('NEWS_LANGUAGE', 'id'),
        'country' => env('NEWS_COUNTRY', 'ID'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 5),
    ],

];
