<?php

return [

    'admin_prefix' => env('ADMIN_PREFIX', 'admin'),

    'currency' => [
        'code' => env('STORE_CURRENCY', 'BDT'),
        'symbol' => env('STORE_CURRENCY_SYMBOL', '৳'),
    ],

    'media' => [
        'disk' => env('MEDIA_DISK', 'public'),
        'persist_in_database' => (bool) env('MEDIA_PERSIST_IN_DB', true),
        'max_upload_kb' => (int) env('MEDIA_MAX_UPLOAD_KB', 2048),
        'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'image/avif'],
        'webp_quality' => (int) env('MEDIA_WEBP_QUALITY', 82),
        'sizes' => [
            'thumb' => [200, 250],
            'card' => [600, 750],
            'detail' => [1200, 1500],
            'og' => [1200, 630],
            'banner' => [1920, 1200],
            'banner_mobile' => [800, 1200],
        ],
    ],

];
