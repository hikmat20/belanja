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

    /*
    |--------------------------------------------------------------------------
    | Aplikasi Android (TWA / Bubblewrap)
    |--------------------------------------------------------------------------
    |
    | package_name: applicationId saat `bubblewrap init`
    | sha256: sidik jari sertifikat penandatangan (boleh lebih dari satu,
    |         pisahkan dengan koma) — dari `bubblewrap build` atau
    |         `keytool -list -v -keystore android.keystore`.
    |
    */

    'twa' => [
        'package_name' => env('TWA_PACKAGE_NAME'),
        'sha256' => env('TWA_SHA256'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
