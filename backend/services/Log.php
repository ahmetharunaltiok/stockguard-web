<?php
declare(strict_types=1);
namespace StockGuard\Services;
final class Log
{
    public static function write(string $level, string $event, array $fields = []): void
    {
        $path = getenv('STOCKGUARD_LOG_DIR') ?: dirname(__DIR__) . '/logs';
        if (!is_dir($path) && !@mkdir($path, 0750, true) && !is_dir($path)) {
            error_log('StockGuard cannot create its log directory.');
            return;
        }
        $line = json_encode(['time' => gmdate(DATE_ATOM), 'event' => $event] + $fields, JSON_INVALID_UTF8_SUBSTITUTE);
        if (@file_put_contents($path . '/' . $level . '.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            error_log('StockGuard log write failed.');
        }
    }
}
