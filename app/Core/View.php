<?php
declare(strict_types=1);

namespace App\Core;

class View
{
    public static function render(string $viewName, array $data = []): void
    {
        $viewPath = __DIR__ . '/../../views/' . ltrim($viewName, '/') . '.php';
        if (!file_exists($viewPath)) {
            http_response_code(500);
            exit('View not found: ' . htmlspecialchars($viewName));
        }

        extract($data, EXTR_SKIP);
        require $viewPath;
    }
}
