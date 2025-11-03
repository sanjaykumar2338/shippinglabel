<?php

return [
    'api_key' => env('SHIPENGINE_API_KEY'),
    'base_url' => env('SHIPENGINE_BASE_URL', 'https://api.shipengine.com'),
    'timeout' => env('SHIPENGINE_TIMEOUT', 15),
    'ship_from' => [
        'name' => env('SHIPENGINE_SHIP_FROM_NAME', 'Quality Movers'),
        'phone' => env('SHIPENGINE_SHIP_FROM_PHONE', '813-555-5555'),
        'company_name' => env('SHIPENGINE_SHIP_FROM_COMPANY', 'Quality Movers & Packers'),
        'address_line1' => env('SHIPENGINE_SHIP_FROM_ADDRESS1', '5010 N Cortez Ave'),
        'address_line2' => env('SHIPENGINE_SHIP_FROM_ADDRESS2'),
        'city_locality' => env('SHIPENGINE_SHIP_FROM_CITY', 'Tampa'),
        'state_province' => env('SHIPENGINE_SHIP_FROM_STATE', 'FL'),
        'postal_code' => env('SHIPENGINE_SHIP_FROM_POSTAL_CODE', '33614'),
        'country_code' => env('SHIPENGINE_SHIP_FROM_COUNTRY', 'US'),
        'address_residential_indicator' => env('SHIPENGINE_SHIP_FROM_RESIDENTIAL', 'no'),
    ],
];
