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

    /*
    |--------------------------------------------------------------------------
    | Webhooks sortants
    |--------------------------------------------------------------------------
    |
    | Chemin vers un bundle d'autorités de certification (format PEM) utilisé
    | pour vérifier les certificats TLS des webhooks. Par défaut, Templanta
    | embarque storage/certs/cacert.pem afin de fonctionner même quand PHP
    | n'a pas de curl.cainfo configuré (Windows, Laragon, etc.).
    |
    */

    'webhooks' => [
        'ca_bundle' => env('WEBHOOK_CA_BUNDLE'),
    ],

];
