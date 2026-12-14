<?php

use Illuminate\Support\Str;

return [
    'driver' => env('SESSION_DRIVER', 'file'),
    'lifetime' => env('SESSION_LIFETIME', 45),
    'expire_on_close' => false,
    'encrypt' => false,
    'files' => storage_path('framework/sessions'),
    'connection' => env('SESSION_CONNECTION'),
    'table' => 'sessions',
    'store' => env('SESSION_STORE'),
    'lottery' => [2, 100],
    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug(env('APP_NAME', 'laravel'), '_').'_session'
    ),
    'path' => '/',
    'domain' => env('SESSION_DOMAIN'),
    // A null default lets Symfony set Secure on HTTPS without breaking local HTTP.
    'secure' => env('SESSION_SECURE_COOKIE', in_array(env('APP_ENV', 'production'), ['local', 'testing'], true) ? null : true),
    'http_only' => true,
    'same_site' => env('SESSION_SAME_SITE', 'lax'),
];
