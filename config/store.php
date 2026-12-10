<?php

return [
    'latitude' => env('STORE_LATITUDE', -6.200000),
    'longitude' => env('STORE_LONGITUDE', 106.816666),
    'max_radius_km' => env('STORE_MAX_RADIUS_KM', 1.0),
    'delivery_enabled' => env('STORE_DELIVERY_ENABLED', true),
    'shipping_cost' => env('STORE_SHIPPING_COST', 1000),
];
