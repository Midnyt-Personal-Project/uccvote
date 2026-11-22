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

    'google' => [
    'client_id' => env('GOOGLE_CLIENT_ID'),
    'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'arkesel' => [
        'key' => env('ARKESEL_API_KEY'),
        'sender_id' => env('ARKESEL_SENDER_ID', 'UCC-EVOTE'),
        'endpoint' => env('ARKESEL_ENDPOINT', 'https://sms.arkesel.com/api/v2/sms/send'),
    ],

    // Paid voting contests: Paystack takes card and mobile money payments.
    'paystack' => [
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
        // Local testing only: pretend every payment succeeded (never works in production).
        'fake' => (bool) env('PAYSTACK_FAKE', false),
    ],

    // USSD gateway (Arkesel USSD format) for paid voting. Callback URL: /api/ussd
    'ussd' => [
        'short_code' => env('USSD_SHORT_CODE'), // e.g. *928*55#, shown on the website
        'webhook_key' => env('USSD_WEBHOOK_KEY'), // if set, the gateway must call /api/ussd?key=...
    ],

    // University student/staff records API (bsapi.ucc.edu.gh)
    'bsapi' => [
        'email' => env('BSAPI_EMAIL'),
        'api_key' => env('BSAPI_API_KEY'),
        'password' => env('BSAPI_PASSWORD'),
        'login_url' => env('BSAPI_LOGIN_URL', 'https://bsapi.ucc.edu.gh/api/login'),
        'student_url' => env('BSAPI_STUDENT_URL'),
        'student_all_url' => env('BSAPI_STUDENT_ALL_URL'),
        'student_cgpa_url' => env('BSAPI_STUDENT_CGPA_URL'),
        'staff_url' => env('BSAPI_STAFF_URL'),
        'staff_url_all' => env('BSAPI_STAFF_URL_ALL'),
        'page_size' => (int) env('BSAPI_PAGE_SIZE', 500),
    ],

];
