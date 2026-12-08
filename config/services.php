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

    'brevo' => [
        'api_key' => env('BREVO_API_KEY'),
    ],

    'supabase' => [
        'url' => env('SUPABASE_URL', 'https://mhrcuhiocqkpfljyddyo.supabase.co'),
        'key' => env('SUPABASE_SERVICE_ROLE_KEY', env('SUPABASE_KEY', 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im1ocmN1aGlvY3FrcGZsanlkZHlvIiwicm9sZSI6ImFub24iLCJpYXQiOjE3ODk2NzkyMjYsImV4cCI6MjEwNTI1NTIyNn0.2YGMK3sC9JgrOdelJhFdxng-gwYPjTI8k1Gd9mUHv3s')),
        'bucket' => env('SUPABASE_STORAGE_BUCKET', 'camp-media'),
    ],

];
