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

    // PayStation payment gateway (same account as the association's DMS): https://paystation.com.bd/documentation
    'paystation' => [
        'sandbox' => (bool) env('PAYSTATION_SANDBOX', true),
        'merchant_id' => env('PAYSTATION_MERCHANT_ID'),
        'password' => env('PAYSTATION_PASSWORD'),
        'sandbox_url' => env('PAYSTATION_SANDBOX_URL', 'https://sandbox.paystation.com.bd'),
        'live_url' => env('PAYSTATION_LIVE_URL', 'https://api.paystation.com.bd'),
        // true: the customer pays the gateway charge; false: the association pays it.
        'pay_with_charge' => (bool) env('PAYSTATION_PAY_WITH_CHARGE', false),
    ],

    // ApiNet SMS gateway (same account as the association's DMS). Without credentials, SMS are only logged.
    'sms' => [
        'enabled' => (bool) env('SMS_ENABLED', false),
        'url' => env('SMS_API_URL', 'https://sms.apinet.club/sendSms'),
        'user_id' => env('SMS_USER_ID'),
        'user_password' => env('SMS_USER_PASSWORD'),
        'campaign_type' => env('SMS_CAMPAIGN_TYPE', 'T'),
        'route_id' => env('SMS_ROUTE_ID', 'RT_Mask'),
        'sender' => env('SMS_SENDER', 'RUGESAA'),
        'ca_bundle' => env('SMS_CA_BUNDLE'),
    ],

];
