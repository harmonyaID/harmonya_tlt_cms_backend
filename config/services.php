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
        // when set, the FE must send the same X-Sitemap-Token header to request a generate
        'token' => env('SITEMAP_TOKEN'),
        // FE path of a property detail, e.g. /stay/{slug}
        'property_path' => env('SITEMAP_PROPERTY_PATH', '/stay'),
        // FE paths of other details (slug from the database)
        'offer_path' => env('SITEMAP_OFFER_PATH', '/offers'),
        'neighbourhood_path' => env('SITEMAP_NEIGHBOURHOOD_PATH', '/neighbourhood'),
        'blog_path' => env('SITEMAP_BLOG_PATH', '/blog'),
        // static FE pages not linked from the menu, comma separated
        'static_paths' => array_values(array_filter(array_map('trim', explode(',', (string)env(
            'SITEMAP_STATIC_PATHS',
            '/about-us/property-management,/about-us/holiday-booking,/property-management,/island-guide/about-the-islands,/offer-last,/boats/transfers'
        ))))),
        // text that marks the FE 404 page (the FE answers 200 for a missing path)
        'not_found_text' => env('SITEMAP_NOT_FOUND_TEXT', 'Error 404'),
        // pages fetched at the same time (the FE can answer 404 when there are too many)
        'batch_size' => (int)env('SITEMAP_BATCH_SIZE', 4),
        // max pages scanned in one generate
        'max_pages' => (int)env('SITEMAP_MAX_PAGES', 600),
        // delay (seconds) before an automatic scan, so the FE cache can revalidate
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

    'visitor' => [
        'hash_secret' => env('VISITOR_HASH_SECRET', 'tlt-visitor-salt-v1'),
    ],

];
