<?php
declare(strict_types=1);
namespace StockGuard\Middleware;
use flight\Engine;
use PDOException;
use StockGuard\Services\{ApiError, Log};
use Throwable;

final class ErrorMiddleware
{
    public function __construct(private Engine $app, private AccessContext $context) {}

    public function respond(Throwable $error, bool $halt = false): void
    {
        $fields = ['user' => $this->context->user['id'] ?? null, 'role' => $this->context->user['role'] ?? null];
        if ($error instanceof ApiError) {
            $status = $error->status;
            $message = $error->getMessage();
            if ($status === 401 || $status === 403) Log::write('error', 'request_rejected', ['status' => $status] + $fields);
        } elseif ($error instanceof PDOException) {
            $state = (string)$error->getCode();
            $status = $state === '23000' ? 409 : 500;
            $message = $status === 409 ? 'A duplicate or related record prevents this change.' : 'The database is unavailable.';
            Log::write('error', 'database_error', ['state' => $state, 'status' => $status] + $fields);
        } else {
            $status = 500;
            $message = 'Unexpected server error.';
            Log::write('error', 'unhandled_error', ['type' => $error::class, 'file' => basename($error->getFile()), 'line' => $error->getLine()] + $fields);
        }
        if ($status === 401) header('WWW-Authenticate: Bearer');
        if ($halt) $this->app->jsonHalt(['error' => $message], $status);
        else $this->app->json(['error' => $message], $status);
    }

    public function run(callable $action, array $arguments, int $success): void
    {
        try { $this->app->json($action(...$arguments), $success); }
        catch (Throwable $error) { $this->respond($error); }
    }
}
