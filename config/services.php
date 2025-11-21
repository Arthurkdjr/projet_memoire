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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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
    | Payment Gateways Configuration
    |--------------------------------------------------------------------------
    */

    'airtel_money' => [
        'api_url' => env('AIRTEL_MONEY_API_URL', 'https://openapi.airtel.africa/'),
        'api_key' => env('AIRTEL_MONEY_API_KEY'),
        'client_id' => env('AIRTEL_MONEY_CLIENT_ID'),
        'client_secret' => env('AIRTEL_MONEY_CLIENT_SECRET'),
        'country' => env('AIRTEL_MONEY_COUNTRY', 'TD'), // Tchad
        'currency' => env('AIRTEL_MONEY_CURRENCY', 'XAF'),
    ],

    'moov_money' => [
        'api_url' => env('MOOV_MONEY_API_URL', 'https://api.moov-africa.com/'),
        'api_key' => env('MOOV_MONEY_API_KEY'),
        'subscription_key' => env('MOOV_MONEY_SUBSCRIPTION_KEY'),
        'country' => env('MOOV_MONEY_COUNTRY', 'TD'), // Tchad
        'currency' => env('MOOV_MONEY_CURRENCY', 'XAF'),
    ],

    'orange_money' => [
        'api_url' => env('ORANGE_MONEY_API_URL', 'https://api.orange.com/'),
        'merchant_key' => env('ORANGE_MONEY_MERCHANT_KEY'),
        'merchant_secret' => env('ORANGE_MONEY_MERCHANT_SECRET'),
        'country' => env('ORANGE_MONEY_COUNTRY', 'TD'), // Tchad
        'currency' => env('ORANGE_MONEY_CURRENCY', 'XAF'),
    ],

    'flutterwave' => [
        'public_key' => env('FLUTTERWAVE_PUBLIC_KEY'),
        'secret_key' => env('FLUTTERWAVE_SECRET_KEY'),
        'encryption_key' => env('FLUTTERWAVE_ENCRYPTION_KEY'),
        'webhook_secret' => env('FLUTTERWAVE_WEBHOOK_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Firebase Cloud Messaging (FCM) Configuration
    |--------------------------------------------------------------------------
    */

    'fcm' => [
        'server_key' => env('FCM_SERVER_KEY'),
    ],

];
