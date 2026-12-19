<?php

return [
    'host' => env('WAHA_HOST', 'localhost'),
    'port' => env('WAHA_PORT', 3000),
    'ssl' => env('WAHA_SSL', false),
    'api_key' => env('WAHA_API_KEY'),
    'timeout' => (int) env('WAHA_TIMEOUT', 30),
    'default_session' => env('WAHA_DEFAULT_SESSION', 'default'),
    'webhook_base' => env('WAHA_WEBHOOK_BASE_URL', 'http://app:8080'),
];
