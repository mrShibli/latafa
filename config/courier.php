<?php

return [
    'default_provider' => env('COURIER_DEFAULT_PROVIDER', 'pathao'),

    'pathao' => [
        'base_urls' => [
            'sandbox' => 'https://courier-api-sandbox.pathao.com',
            'live' => 'https://api-hermes.pathao.com',
        ],
        'client_id' => env('PATHAO_CLIENT_ID'),
        'client_secret' => env('PATHAO_CLIENT_SECRET'),
        'username' => env('PATHAO_USERNAME'),
        'password' => env('PATHAO_PASSWORD'),
        'store_id' => env('PATHAO_STORE_ID'),
        'environment' => env('PATHAO_ENVIRONMENT', 'sandbox'),
        'balance_path' => env('PATHAO_BALANCE_PATH'),
        'webhook_secret' => env('PATHAO_WEBHOOK_SECRET'),
        'default_weight' => 0.5,
        'delivery_type' => 48,
    ],

    'steadfast' => [
        'base_url' => env('STEADFAST_BASE_URL', 'https://portal.packzy.com/api/v1'),
        'api_key' => env('STEADFAST_API_KEY'),
        'secret_key' => env('STEADFAST_SECRET_KEY'),
        'webhook_secret' => env('STEADFAST_WEBHOOK_SECRET'),
        'delivery_type' => 0,
    ],

    'carrybee' => [
        'base_urls' => [
            'sandbox' => 'https://sandbox.carrybee.com',
            'live' => 'https://developers.carrybee.com',
        ],
        'client_id' => env('CARRYBEE_CLIENT_ID'),
        'client_secret' => env('CARRYBEE_CLIENT_SECRET'),
        'client_context' => env('CARRYBEE_CLIENT_CONTEXT'),
        'store_id' => env('CARRYBEE_STORE_ID'),
        'environment' => env('CARRYBEE_ENVIRONMENT', 'sandbox'),
        'webhook_secret' => env('CARRYBEE_WEBHOOK_SECRET'),
        'default_weight_grams' => 500,
        'delivery_type' => 1,
        'product_type' => 1,
    ],
];
