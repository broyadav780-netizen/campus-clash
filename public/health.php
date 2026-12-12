<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

if (!App\Database::available()) {
    http_response_code(503);
    echo json_encode(['status' => 'unavailable']);
    exit;
}

echo json_encode(['status' => 'ok']);
