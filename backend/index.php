<?php
declare(strict_types=1);
use flight\Engine;
use StockGuard\Config\Settings;
use StockGuard\Services\Container;

ini_set('display_errors', '0');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
if (!is_file(__DIR__ . '/vendor/autoload.php')) {
    http_response_code(503);
    header('Content-Type: application/json');
    echo '{"error":"Service temporarily unavailable."}';
    exit;
}
require __DIR__ . '/vendor/autoload.php';

$app = new Engine();
$app->set('flight.allow_method_override', false);
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$app->set('flight.base_url', $base === '/' || $base === '.' ? '/' : $base);
(require __DIR__ . '/routes/api.php')($app, new Container(Settings::load()));
$app->start();
