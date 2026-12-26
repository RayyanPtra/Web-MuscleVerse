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

    // API server Muscle Verse (akun pemain, dipakai juga oleh aplikasi AR)
    'muscleverse_api' => [
        'url' => env('MUSCLEVERSE_API_URL', 'http://kelompok4.202.10.47.91.sslip.io/api'),
        'timeout' => (int) env('MUSCLEVERSE_API_TIMEOUT', 10),
        // Kunci endpoint /api/admin/* (panel admin). Hanya dipakai di server, jangan dikirim ke browser.
        'admin_key' => env('MUSCLEVERSE_ADMIN_KEY'),
        // Opsional, untuk di VPS: isi URL dengan http://127.0.0.1/api dan host ini dengan
        // kelompok4.202.10.47.91.sslip.io agar kunci admin tidak lewat internet. Kosongkan di laptop.
        'host' => env('MUSCLEVERSE_API_HOST'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
