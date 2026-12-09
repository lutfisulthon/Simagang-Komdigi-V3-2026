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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'rag' => [
        'url' => env('RAG_SERVICE_URL', 'http://127.0.0.1:8001'),
        'api_key' => env('RAG_SERVICE_API_KEY'),
    ],

    // Login lewat Portal SSO (SatuAkses). Nonaktif bila salah satu nilai kosong.
    'portal_sso' => [
        'url' => rtrim((string) env('PORTAL_URL', ''), '/'),
        'client_id' => env('SSO_CLIENT_ID'),
        'client_secret' => env('SSO_CLIENT_SECRET'),
        'timeout' => (int) env('SSO_TIMEOUT', 5),
    ],

    // Push notification aplikasi mobile lewat Firebase Cloud Messaging (HTTP v1).
    // Nonaktif bila file service account tidak ada. project_id diambil dari file itu.
    'fcm' => [
        'credentials' => env('FIREBASE_CREDENTIALS', storage_path('app/private/firebase-credentials.json')),
        'timeout' => (int) env('FCM_TIMEOUT', 5),
    ],

];
