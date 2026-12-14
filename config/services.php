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

    'bank_transfer' => [
        'bank_name' => env('BANK_NAME', 'Commercial Bank / BOC'),
        'account_name' => env('BANK_ACCOUNT_NAME', 'N. A. Kumara'),
        'account_number' => env('BANK_ACCOUNT_NUMBER', '0000000000'),
        'branch' => env('BANK_BRANCH', 'Dankotuwa'),
        'qr_image_url' => env('BANK_QR_IMAGE_URL', ''), // optional: LankaQR image link
    ],

    'telegram_alert' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),
        'chat_id' => env('TELEGRAM_ADMIN_CHAT_ID', ''),
    ],

];
