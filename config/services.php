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
        // path detail properti di FE, contoh: /stay/{slug}
        'property_path' => env('SITEMAP_PROPERTY_PATH', '/stay'),
        // path detail lain di FE (slug diambil dari database)
        'offer_path' => env('SITEMAP_OFFER_PATH', '/offers'),
        'neighbourhood_path' => env('SITEMAP_NEIGHBOURHOOD_PATH', '/neighbourhood'),
        'blog_path' => env('SITEMAP_BLOG_PATH', '/blog'),
        // halaman statis FE yang tidak di-link dari menu, dipisah koma
        'static_paths' => array_values(array_filter(array_map('trim', explode(',', (string)env(
            'SITEMAP_STATIC_PATHS',
            '/about-us/property-management,/about-us/holiday-booking,/property-management,/island-guide/about-the-islands,/offer-last,/boats/transfers'
        ))))),
        // teks penanda halaman 404 FE (FE membalas 200 untuk path yang tidak ada)
        'not_found_text' => env('SITEMAP_NOT_FOUND_TEXT', 'Error 404'),
        // jumlah halaman yang diambil bersamaan (FE bisa membalas 404 kalau terlalu banyak)
        'batch_size' => (int)env('SITEMAP_BATCH_SIZE', 4),
        // batas jumlah halaman yang di-scan dalam satu kali generate
        'max_pages' => (int)env('SITEMAP_MAX_PAGES', 600),
        // jeda (detik) sebelum scan otomatis jalan, memberi waktu cache FE ter-revalidate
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
