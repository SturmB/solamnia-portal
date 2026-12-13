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

    'pushover' => [
        'token' => env('PUSHOVER_TOKEN'),
        'user' => env('PUSHOVER_USER'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'lldap' => [
        'base_url' => env('LLDAP_BASE_URL'),
        'username' => env('LLDAP_USERNAME'),
        'password' => env('LLDAP_PASSWORD'),
        'ldap_url' => env('LLDAP_LDAP_URL'),
        'base_dn' => env('LLDAP_BASE_DN'),
    ],

    'plex' => [
        'token' => env('PLEX_TOKEN'),
        'client_identifier' => env('PLEX_CLIENT_IDENTIFIER', 'solamnia-portal'),
        'machine_identifier' => env('PLEX_MACHINE_IDENTIFIER'),
        'library_section_ids' => env('PLEX_LIBRARY_SECTION_IDS'),
        'inviter_email' => env('PLEX_INVITER_EMAIL'),
    ],

    'authelia' => [
        'base_url' => env('AUTHELIA_BASE_URL'),
        'client_id' => env('AUTHELIA_CLIENT_ID'),
        'client_secret' => env('AUTHELIA_CLIENT_SECRET'),
        'redirect' => env('AUTHELIA_REDIRECT_URI', '/auth/callback'),
    ],

    'uptimekuma' => [
        'url' => env('UPTIME_KUMA_URL'),
        'status_page' => env('UPTIME_KUMA_STATUS_PAGE', 'solamnia'),
        'timeout' => 2,
    ],
];
