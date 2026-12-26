<?php

return [
    'name' => 'BahagiBil',
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost:8080'),
    'timezone' => 'UTC',
    'locale' => 'en',
    'fallback_locale' => 'en',
    'cipher' => 'AES-256-CBC',
    // Nothing is encrypted with it: there are no sessions or cookies. Laravel only wants one to exist.
    'key' => env('APP_KEY', 'base64:MDEyMzQ1Njc4OTAxMjM0NTY3ODkwMTIzNDU2Nzg5MDE='),
    'maintenance' => ['driver' => 'file'],
];
