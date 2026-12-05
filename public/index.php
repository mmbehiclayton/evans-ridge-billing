<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
// Let PHP's built-in server (local testing) serve static files itself
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}

// In a different layout, point this at wherever src/ lives
require dirname(__DIR__) . '/src/bootstrap.php';
require ROOT . '/src/routes.php';
