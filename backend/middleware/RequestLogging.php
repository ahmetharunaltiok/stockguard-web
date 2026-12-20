<?php
declare(strict_types=1);
namespace StockGuard\Middleware;
use flight\Engine;
use flight\net\Route;
use StockGuard\Services\Log;
final class RequestLogging
{
    private string $pattern = 'unmatched';
    public function __construct(private Engine $app, private AccessContext $context) {}

    public function register(): void
    {
        $this->app->onEvent('flight.route.matched', function (Route $route): void {
            $this->pattern = $route->pattern;
        });
        $this->app->before('start', function (): void {
            $started = microtime(true);
            $method = $this->app->request()->method;
            register_shutdown_function(function () use ($started, $method): void {
                Log::write('info', 'request', [
                    'method' => $method, 'route' => $this->pattern, 'status' => http_response_code() ?: 200,
                    'user' => $this->context->user['id'] ?? null, 'role' => $this->context->user['role'] ?? null,
                    'ms' => (int)round((microtime(true) - $started) * 1000),
                ]);
            });
        });
    }
}
