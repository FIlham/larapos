<?php

return [
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
    'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
    'server_key' => env('MIDTRANS_SERVER_KEY', ''),
    'snap_url' => env('MIDTRANS_SNAP_URL', 'https://app.sandbox.midtrans.com/snap/v1'),

    'store' => [
        'latitude' => env('STORE_LATITUDE', -6.200000),
        'longitude' => env('STORE_LONGITUDE', 106.816666),
        'max_radius_km' => env('STORE_MAX_RADIUS_KM', 1.0),
        'delivery_enabled' => env('STORE_DELIVERY_ENABLED', true),
        'shipping_cost' => env('STORE_SHIPPING_COST', 1000),
    ],
];