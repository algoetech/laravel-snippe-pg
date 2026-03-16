<?php

return [
    /**
     * Snippe Secret Key
     * Found in your Snippe Dashboard Settings
     */
    'secret_key' => env('SNIPPE_SECRET_KEY'),

    /**
     * Snippe Webhook Secret
     * Used to verify webhook signatures
     */
    'webhook_secret' => env('SNIPPE_WEBHOOK_SECRET'),

    /**
     * Default Currency
     */
    'currency' => env('SNIPPE_CURRENCY', 'TZS'),

    /**
     * Environment (sandbox or live)
     */
    'environment' => env('SNIPPE_ENVIRONMENT', 'sandbox'),

    /**
     * Base URI for Snippe API
     */
    'base_uri' => env('SNIPPE_BASE_URI', 'https://api.snippe.sh'),

    /**
     * Database Settings
     * If enabled, the package will attempt to fetch keys from the specified table.
     */
    'database' => [
        'enabled' => env('SNIPPE_DB_CONFIG', false),
        'table' => env('SNIPPE_DB_TABLE', 'settings'),
        'key_column' => env('SNIPPE_DB_KEY_COLUMN', 'key'),
        'value_column' => env('SNIPPE_DB_VALUE_COLUMN', 'value'),
    ],
];
