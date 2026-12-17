<?php
declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    if (is_string($path) && $path !== '/' && is_file(__DIR__ . $path) && !str_ends_with($path, '.php')) {
        return false;
    }
}

/** @var \App\Core\App $app */
$app = require dirname(__DIR__) . '/bootstrap.php';
$app->run();
