<?php
declare(strict_types=1);
use flight\Engine;
use StockGuard\Services\{ApiError, Container, CurrencyService, Input, InventoryService, Log};

return static function (Engine $app, Container $container): void {
    $route = static function (string $pattern, callable $action, int $success = 200) use ($app): void {
        $app->route($pattern, static function (...$args) use ($app, $action, $success) {
            try {
                $app->json($action(...$args), $success);
            } catch (ApiError $error) {
                $app->json(['error' => $error->getMessage()], $error->status);
            } catch (PDOException $error) {
                Log::write('error', 'database_error', ['state' => (string)$error->getCode()]);
                $conflict = (string)$error->getCode() === '23000';
                $app->json(['error' => $conflict ? 'A duplicate or related record prevents this change.' : 'The database is unavailable.'], $conflict ? 409 : 500);
            } catch (Throwable $error) {
                Log::write('error', 'unhandled_error', ['type' => $error::class, 'file' => basename($error->getFile()), 'line' => $error->getLine()]);
                $app->json(['error' => 'Unexpected server error.'], 500);
            }
        });
    };
    $body = static function () use ($app): array {
        $raw = $app->request()->getBody();
        if (strlen($raw) > 32768 || !str_starts_with(ltrim($raw), '{')) throw new ApiError(400, 'Expected a JSON object.');
        try { return json_decode($raw, true, 32, JSON_THROW_ON_ERROR); }
        catch (JsonException) { throw new ApiError(400, 'Invalid JSON body.'); }
    };
    $app->map('notFound', static fn() => $app->json(['error' => 'Route not found.'], 404));

    $route('GET /health', static fn() => ['status' => 'ok']);
    $route('GET /dashboard', static fn() => InventoryService::dashboard($container->resources()));
    $route('GET /currency', static fn() => (new CurrencyService($container->config['currency_url']))->convert($_GET));
    foreach (['users', 'categories', 'suppliers', 'products', 'movements'] as $name) {
        $service = static fn() => $container->resources()[$name];
        $route("GET /$name", static fn() => $service()->all());
        $route("GET /$name/@id", static fn($id) => $service()->one(Input::int($id)));
        $route("POST /$name", static fn() => $service()->create($body()), 201);
        $route("PUT /$name/@id", static fn($id) => $service()->update(Input::int($id), $body()));
        $route("DELETE /$name/@id", static function ($id) use ($service): array {
            $service()->delete(Input::int($id));
            return ['status' => 'deleted'];
        });
    }
};
