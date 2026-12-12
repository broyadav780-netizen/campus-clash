<?php

declare(strict_types=1);

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$staticFile = __DIR__ . $requestPath;
if ($requestPath !== '/' && is_file($staticFile)) {
    return false;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Router;

$router = new Router();
require dirname(__DIR__) . '/routes/web.php';

$requestedPath = (string) ($_GET['route'] ?? '');
if ($requestedPath === '') {
    $uriPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $publicPath = '/public';
    if (str_starts_with($uriPath, $publicPath)) {
        $uriPath = substr($uriPath, strlen($publicPath));
    }
    $requestedPath = $uriPath;
}

$router->dispatch($requestedPath, $_SERVER['REQUEST_METHOD'] ?? 'GET');

