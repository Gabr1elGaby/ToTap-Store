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

    'vip_reseller' => [
        'api_id' => env('NEW_API_ID', env('VIP_RESELLER_API_ID', env('VIP_API_ID', 'UEsJ21pX'))),
        'api_key' => env('NEW_API_KEY', env('VIP_RESELLER_API_KEY', env('VIP_API_KEY', '643539764a19dbfe3bf09c343bb816f8dc9985522545ab0c1fcbcc921ea6c111'))),
        'base_url' => env('VIP_RESELLER_BASE_URL', 'https://vip-reseller.co.id/api'),
    ],

    'midtrans' => [
        'merchant_id' => env('MIDTRANS_MERCHANT_ID', 'M720440362'),
        'client_key' => env('MIDTRANS_CLIENT_KEY', 'Mid-client-j5_lQIPsu4FpDtlk'),
        'server_key' => env('MIDTRANS_SERVER_KEY', 'Mid-server-ckZHwiXrG6K0f-NXv3ykujHi'),
        'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
    ],

    'tripay' => [
        'api_key' => env('TRIPAY_API_KEY', 'CalVGyLu3IFWY2IY1kNYpoCsE7pjeW2tRmFtaUiQ'),
        'private_key' => env('TRIPAY_PRIVATE_KEY', 'NQwFB-5jb1M-3wmmR-RqZvH-L329i'),
        'merchant_code' => env('TRIPAY_MERCHANT_CODE', 'T52431'),
        'is_production' => env('TRIPAY_IS_PRODUCTION', true),
    ],

    'duitku' => [
        'merchant_code' => env('DUITKU_MERCHANT_CODE', 'DS34557'),
        'api_key' => env('DUITKU_API_KEY', '4c127f4a1e4edb4a411d5d753c22762a'),
        'is_production' => env('DUITKU_IS_PRODUCTION', false),
    ],

    'fonnte' => [
        'token' => env('FONNTE_TOKEN', '7rYeC3EsZAxizJDTFPin'),
    ],

    'gopay' => [
        'webhook_secret' => env('GOPAY_WEBHOOK_SECRET', 'G4b-4M3l_T0T4p'),
    ],

    'fintar' => [
        'api_key' => env('FINTAR_API_KEY', 'ft_live_kqr3Cwzmp60DXoX_4CTrA4qWW5mhmlZbzBD3y-SIE3A'),
        'webhook_secret' => env('FINTAR_WEBHOOK_SECRET', 'whsec_geCuVM4rAzPzyx2-0SOgHrD8f81yrxbElDybggMJDx0'),
        'base_url' => env('FINTAR_BASE_URL', 'https://api.fintar.id/v1'),
    ],

    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID', '741753420595-5srp3jlkhoh4lqr7ao775j4ssuac7ge3.apps.googleusercontent.com'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => env('GOOGLE_REDIRECT_URI', 'https://totapstore.com/auth/google/callback'),
    ],

];

