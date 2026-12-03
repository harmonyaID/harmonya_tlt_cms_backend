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

    'sitemap' => [
        // jika diisi, FE wajib mengirim header X-Sitemap-Token yang sama saat request generate
        'token' => env('SITEMAP_TOKEN'),
        // jeda (detik) sebelum scan otomatis jalan, memberi waktu cache FE ter-revalidate
        // path detail properti di FE, contoh: /stay/{slug}
        'property_path' => env('SITEMAP_PROPERTY_PATH', '/stay'),
        'auto_delay' => (int)env('SITEMAP_AUTO_DELAY', 60),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
