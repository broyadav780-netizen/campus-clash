<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'Campus Clash'),
    'env' => env('APP_ENV', 'production'),
    'debug' => filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim(env('APP_URL', 'http://localhost'), '/'),
    'key' => env('APP_KEY', ''),
    'timezone' => env('TIMEZONE', 'Asia/Kolkata'),
];

