<?php

declare(strict_types=1);

namespace App;

use Closure;

final class Router
{
    private array $routes = [];

    public function get(string $path, Closure $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, Closure $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, Closure $handler): void
    {
        $path = '/' . trim($path, '/');
        $this->routes[$method][$path] = $handler;
    }

    public function dispatch(string $path, string $method): void
    {
        $path = '/' . trim($path, '/');
        $handler = $this->routes[$method][$path] ?? null;

        if ($handler === null) {
            http_response_code(404);
            require dirname(__DIR__) . '/resources/views/pages/404.php';
            return;
        }

        $handler();
    }
}

