<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $file = ROOT . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

if (is_file(ROOT . '/vendor/autoload.php')) {
    require ROOT . '/vendor/autoload.php';
}

$configFile = ROOT . '/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    exit('Missing config.php – copy config.example.php and fill it in.');
}
App\Core\Config::load(require $configFile);

$isDev = App\Core\Config::get('env') === 'development';
error_reporting(E_ALL);
ini_set('display_errors', $isDev ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/storage/logs/php-error.log');
date_default_timezone_set('Europe/Prague');
mb_internal_encoding('UTF-8');

require ROOT . '/app/helpers.php';
