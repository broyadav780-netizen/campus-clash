<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class View
{
    public static function render(string $template, array $data = []): void
    {
        $templatePath = dirname(__DIR__) . '/resources/views/' . $template . '.php';
        if (!is_file($templatePath)) {
            throw new RuntimeException('View not found: ' . $template);
        }
        extract($data, EXTR_SKIP);
        require dirname(__DIR__) . '/resources/views/layouts/base.php';
    }

    public static function renderPage(string $template, array $data = []): void
    {
        $templatePath = dirname(__DIR__) . '/resources/views/' . $template . '.php';
        if (!is_file($templatePath)) {
            throw new RuntimeException('View not found: ' . $template);
        }
        extract($data, EXTR_SKIP);
        require $templatePath;
    }
}

