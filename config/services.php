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

    /*
    |--------------------------------------------------------------------------
    | Visitor Sign-In Providers
    |--------------------------------------------------------------------------
    |
    | People who visit a public card sign in with one of these to comment or
    | leave a review. A provider only appears in the sign-in sheet once both
    | its id and secret are set, so leaving them blank simply hides it.
    |
    */

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => '/visitor/auth/google/callback',
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => '/visitor/auth/facebook/callback',
    ],

    // Apple has no fixed client secret: it is a token signed with the .p8 key
    // and good for at most six months. Given the Team ID, Key ID and key,
    // the provider signs a fresh one on every sign-in, so nothing expires.
    // APPLE_CLIENT_SECRET is only for a hand-made token, if ever needed.
    'apple' => [
        'client_id' => env('APPLE_CLIENT_ID'),
        'client_secret' => env('APPLE_CLIENT_SECRET'),
        'team_id' => env('APPLE_TEAM_ID'),
        'key_id' => env('APPLE_KEY_ID'),
        // A path to the .p8 file (relative to the project, or absolute), or
        // the key itself with its line breaks written as \n.
        'private_key' => (static function (mixed $key): ?string {
            if (! is_string($key) || trim($key) === '') {
                return null;
            }

            if (str_contains($key, '-----BEGIN')) {
                return str_replace('\\n', "\n", $key);
            }

            $absolute = preg_match('~^([a-zA-Z]:)?[\\\\/]~', $key) === 1;

            return $absolute ? $key : base_path($key);
        })(env('APPLE_PRIVATE_KEY')),
        'passphrase' => env('APPLE_PASSPHRASE'),
        'redirect' => '/visitor/auth/apple/callback',
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
