<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Stripe API Keys
    |--------------------------------------------------------------------------
    |
    | Here you may specify your Stripe API keys. These keys are used to
    | authenticate requests to the Stripe API.
    |
    */

    'publishable_key' => env('STRIPE_KEY'),
    'secret_key' => env('STRIPE_SECRET'),
    'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Platform Configuration
    |--------------------------------------------------------------------------
    |
    | These settings configure the platform account and fees for payment splits.
    |
    */

    'platform' => [
        'account_id' => env('PAYMENT_SPLIT_PLATFORM_STRIPE_ACCOUNT'),
        'fee_percentage' => env('PAYMENT_SPLIT_PLATFORM_FEE_PERCENTAGE', 2.5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Supported Countries
    |--------------------------------------------------------------------------
    |
    | List of countries where Stripe Connect accounts can be created and
    | receive transfers. Each country may have different requirements.
    |
    */

    'supported_countries' => explode(',', env('STRIPE_SUPPORTED_COUNTRIES', 'US,CA,GB,AU')),

    /*
    |--------------------------------------------------------------------------
    | Currency Configuration
    |--------------------------------------------------------------------------
    |
    | Default currencies for different countries. This helps determine
    | the appropriate currency for payments in each region.
    |
    */

    'country_currencies' => [
        'US' => 'USD',
        'CA' => 'CAD',
        'GB' => 'GBP',
        'AU' => 'AUD',
        'DE' => 'EUR',
        'FR' => 'EUR',
        'ES' => 'EUR',
        'IT' => 'EUR',
        'NL' => 'EUR',
        'SE' => 'SEK',
        'NO' => 'NOK',
        'DK' => 'DKK',
        'FI' => 'EUR',
        'IE' => 'EUR',
        'AT' => 'EUR',
        'BE' => 'EUR',
        'CH' => 'CHF',
        'LU' => 'EUR',
        'PT' => 'EUR',
        'GR' => 'EUR',
        'PL' => 'PLN',
        'CZ' => 'CZK',
        'SK' => 'EUR',
        'HU' => 'HUF',
        'SI' => 'EUR',
        'LV' => 'EUR',
        'LT' => 'EUR',
        'EE' => 'EUR',
        'MT' => 'EUR',
        'CY' => 'EUR',
        'BG' => 'BGN',
        'RO' => 'RON',
        'HR' => 'EUR',
        'JP' => 'JPY',
        'SG' => 'SGD',
        'HK' => 'HKD',
        'NZ' => 'NZD',
        'MY' => 'MYR',
        'TH' => 'THB',
        'IN' => 'INR',
        'BR' => 'BRL',
        'MX' => 'MXN',
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for handling Stripe webhooks. These events are crucial
    | for updating payment and transfer statuses.
    |
    */

    'webhooks' => [
        'tolerance' => 300, // 5 minutes
        'events' => [
            'payment_intent.succeeded',
            'payment_intent.payment_failed',
            'transfer.created',
            'transfer.updated',
            'transfer.paid',
            'transfer.failed',
            'account.updated',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Transfer Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for handling transfers to connected accounts.
    |
    */

    'transfers' => [
        'automatic' => env('STRIPE_AUTO_TRANSFER', true),
        'minimum_amount' => env('STRIPE_MIN_TRANSFER_AMOUNT', 50), // In cents
        'maximum_amount' => env('STRIPE_MAX_TRANSFER_AMOUNT', 100000000), // In cents
    ],
];