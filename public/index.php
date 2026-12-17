<?php
declare(strict_types=1);

/*
 * AgroLocal – Front Controller (singurul fișier PHP accesibil public).
 * Toate cererile sunt redirecționate aici de public/.htaccess și dispecerizate de App\Core\Router.
 */

// Serverul încorporat PHP (php -S) servește direct fișierele statice existente.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    if (is_string($path) && $path !== '/' && is_file(__DIR__ . $path) && !str_ends_with($path, '.php')) {
        return false;
    }
}

/** @var \App\Core\App $app */
$app = require dirname(__DIR__) . '/bootstrap.php';
$app->run();
