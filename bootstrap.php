<?php
declare(strict_types=1);

/*
 * Punctul de pornire al aplicației AgroLocal (folosit de public/index.php și de teste).
 */

use App\Core\App;
use App\Core\Env;

if (is_file(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// Autoloader PSR-4 de rezervă: aplicația pornește și fără `composer install`.
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once __DIR__ . '/src/helpers.php';

Env::load(__DIR__ . '/.env');
date_default_timezone_set(Env::get('APP_TIMEZONE', 'Europe/Bucharest') ?? 'Europe/Bucharest');

return new App(__DIR__);
