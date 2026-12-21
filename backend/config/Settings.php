<?php
declare(strict_types=1);
namespace StockGuard\Config;
final class Settings
{
    public static function load(): array
    {
        $config = require __DIR__ . '/config.example.php';
        if (is_file(__DIR__ . '/config.php')) $config = array_replace($config, require __DIR__ . '/config.php');
        foreach (['db_dsn','db_user','db_password','jwt_secret','jwt_issuer','currency_url'] as $name) {
            $env = getenv('STOCKGUARD_' . strtoupper($name));
            if ($env !== false) $config[$name] = $env;
        }
        return $config;
    }
}
