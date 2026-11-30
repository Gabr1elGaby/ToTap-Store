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
        'api_id' => env('NEW_API_ID', env('VIP_RESELLER_API_ID', env('VIP_API_ID'))),
        'api_key' => env('NEW_API_KEY', env('VIP_RESELLER_API_KEY', env('VIP_API_KEY'))),
        'base_url' => env('VIP_RESELLER_BASE_URL', 'https://vip-reseller.co.id/api'),
    ],

    'midtrans' => [
        'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
    ],

    'tripay' => [
        'api_key' => env('TRIPAY_API_KEY'),
        'private_key' => env('TRIPAY_PRIVATE_KEY'),
        'merchant_code' => env('TRIPAY_MERCHANT_CODE'),
        'is_production' => env('TRIPAY_IS_PRODUCTION', true),
    ],

    'duitku' => [
        'merchant_code' => env('DUITKU_MERCHANT_CODE'),
        'api_key' => env('DUITKU_API_KEY'),
        'is_production' => env('DUITKU_IS_PRODUCTION', false),
    ],

    'fonnte' => [
        'token' => env('FONNTE_TOKEN'),
    ],

    'gopay' => [
        'webhook_secret' => env('GOPAY_WEBHOOK_SECRET'),
    ],

    'fintar' => [
        'api_key' => env('FINTAR_API_KEY'),
        'webhook_secret' => env('FINTAR_WEBHOOK_SECRET'),
        'base_url' => env('FINTAR_BASE_URL', 'https://api.fintar.id/v1'),
    ],

    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => env('GOOGLE_REDIRECT_URI', 'https://totapstore.com/auth/google/callback'),
    ],

];

