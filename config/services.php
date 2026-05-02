<?php

$stripeLocal = [];
$stripeLocalPath = __DIR__.'/stripe.local.php';
if (is_file($stripeLocalPath)) {
    /** @var array<string, mixed> $loaded */
    $loaded = require $stripeLocalPath;
    $stripeLocal = is_array($loaded) ? $loaded : [];
}

$stripeKey = $stripeLocal['key'] ?? null;
$stripeKey = (is_string($stripeKey) && trim($stripeKey) !== '') ? trim($stripeKey) : (env('STRIPE_KEY') ?: env('STRIPE_PUBLISHABLE_KEY') ?: env('STRIPE_PUBLIC_KEY'));

$stripeSecret = $stripeLocal['secret'] ?? null;
$stripeSecret = (is_string($stripeSecret) && trim($stripeSecret) !== '') ? trim($stripeSecret) : (env('STRIPE_SECRET') ?: env('STRIPE_SECRET_KEY'));

$httpSslCaFromEnv = env('HTTP_SSL_CA_BUNDLE');
$httpSslCaFromEnv = is_string($httpSslCaFromEnv) ? trim($httpSslCaFromEnv) : '';
$defaultCaBundlePath = base_path('storage/app/cacert.pem');
$httpSslCaBundle = $httpSslCaFromEnv !== ''
    ? $httpSslCaFromEnv
    : (is_readable($defaultCaBundlePath) ? $defaultCaBundlePath : null);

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

    'stripe' => [
        'key' => $stripeKey,
        'secret' => $stripeSecret,
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'currency' => strtolower((string) env('STRIPE_CURRENCY', 'usd')),
        // Stripe Connect (Standard) — get from Stripe Dashboard → Connect → Settings
        'connect_client_id' => env('STRIPE_CONNECT_CLIENT_ID'),
    ],

    'square' => [
        'app_id' => env('SQUARE_APP_ID'),
        'app_secret' => env('SQUARE_APP_SECRET'),
        // 'production' or 'sandbox'
        'environment' => env('SQUARE_ENVIRONMENT', 'production'),
        'currency' => strtoupper((string) env('SQUARE_CURRENCY', 'USD')),
        // Optional override; must be https://connect.squareupsandbox.com or https://connect.squareup.com (no /oauth2 path).
        'oauth_base_url' => env('SQUARE_OAUTH_BASE_URL'),
        // OAuth redirect URI registered in Square Developer (must match exactly). Falls back to app route if unset.
        'redirect_url' => env('SQUARE_REDIRECT_URL'),
    ],

    'google' => [
        'maps_api_key' => env('GOOGLE_MAPS_API_KEY', ''),
    ],

    /*
    | Guzzle/cURL TLS: fixes "cURL error 60: unable to get local issuer certificate" on
    | Windows PHP when no system CA bundle is configured. Set HTTP_SSL_CA_BUNDLE or place
    | https://curl.se/ca/cacert.pem at storage/app/cacert.pem (gitignored).
    */
    'http_client' => [
        'ssl_ca_bundle' => $httpSslCaBundle,
    ],

];
