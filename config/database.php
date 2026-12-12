<?php

declare(strict_types=1);

return [
    'host' => env('DB_HOST', env('MYSQLHOST', '127.0.0.1')),
    'port' => (int) env('DB_PORT', env('MYSQLPORT', '3306')),
    'database' => env('DB_DATABASE', env('MYSQLDATABASE', 'campus_clash')),
    'username' => env('DB_USERNAME', env('MYSQLUSER', 'campus_clash_app')),
    'password' => env('DB_PASSWORD', env('MYSQLPASSWORD', '')),
    'charset' => 'utf8mb4',
];

