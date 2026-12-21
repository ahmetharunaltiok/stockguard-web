<?php
declare(strict_types=1);
use flight\Engine;
use StockGuard\Middleware\{AccessContext, AuthMiddleware, ErrorMiddleware, RequestLogging, RoleMiddleware};
use StockGuard\Services\{ApiError, Container, CurrencyService, Input, InventoryService, Log, TokenService};

return static function (Engine $app, Container $container): void {
    $context = new AccessContext();
    $errors = new ErrorMiddleware($app, $context);
    $tokens = new TokenService($container->config['jwt_secret'], $container->config['jwt_issuer']);
    $auth = new AuthMiddleware($container, $tokens, $context, $errors);
    $admin = new RoleMiddleware('admin', $context, $errors);
    (new RequestLogging($app, $context))->register();
    $app->map('error', static fn(Throwable $error) => $errors->respond($error, true));
    $app->map('notFound', static fn() => $app->json(['error' => 'Route not found.'], 404));

    $route = static function (string $pattern, callable $action, int $success = 200, string $access = 'signed') use ($app, $errors, $auth, $admin): void {
        $route = $app->route($pattern, static fn(...$args) => $errors->run($action, $args, $success));
        if ($access !== 'public') $route->addMiddleware($auth);
        if ($access === 'admin') $route->addMiddleware($admin);
    };
    $body = static function () use ($app): array {
        $mediaType = trim(explode(';', (string)$app->request()->type, 2)[0]);
        if (strcasecmp($mediaType, 'application/json') !== 0) throw new ApiError(415, 'Send a JSON request with Content-Type application/json.');
        $raw = $app->request()->getBody();
        if (strlen($raw) > 32768 || !str_starts_with(ltrim($raw), '{')) throw new ApiError(400, 'Expected a JSON object.');
        try { return json_decode($raw, true, 32, JSON_THROW_ON_ERROR); }
        catch (JsonException) { throw new ApiError(400, 'Invalid JSON body.'); }
    };

    $route('GET /health', static fn() => ['status' => 'ok'], access: 'public');
    $route('POST /auth/register', static function () use ($container, $body, $context): array {
        $user = $container->resources()['users']->register($body());
        $context->user = $user;
        Log::write('info', 'registration_success', ['user' => $user['id'], 'role' => $user['role']]);
        return $user;
    }, 201, 'public');
    $route('POST /auth/login', static function () use ($container, $body, $tokens, $context): array {
        try {
            $session = $container->resources()['users']->authenticate($body(), $tokens);
        } catch (ApiError $error) {
            if (in_array($error->status, [400,401,415], true)) Log::write('error', 'login_failed', ['status' => $error->status]);
            throw $error;
        }
        $user = $session['user'];
        $context->user = $user;
        Log::write('info', 'login_success', ['user' => $user['id'], 'role' => $user['role']]);
        return $session;
    }, access: 'public');

    $route('GET /me', static fn() => $context->user);
    $route('GET /dashboard', static fn() => InventoryService::dashboard($container->resources()));
    $route('GET /currency', static fn() => (new CurrencyService($container->config['currency_url']))->convert($_GET));
    foreach (['users','categories','suppliers','products','movements'] as $name) {
        $service = static fn() => $container->resources()[$name];
        $read = $name === 'users' ? 'admin' : 'signed';
        $route("GET /$name", static fn() => $service()->all(), access: $read);
        $route("GET /$name/@id", static fn($id) => $service()->one(Input::int($id)), access: $read);
        $route("POST /$name", static function () use ($body, $service, $name, $context): array {
            $data = $body();
            if ($name === 'movements') $data['user_id'] = $context->user['id'];
            $record = $service()->create($data);
            if ($name === 'users') Log::write('info', 'user_created', ['user' => $context->user['id'], 'created_user' => $record['id']]);
            return $record;
        }, 201, $name === 'movements' ? 'signed' : 'admin');
        $route("PUT /$name/@id", static fn($id) => $service()->update(Input::int($id), $body()), access: 'admin');
        $route("DELETE /$name/@id", static function ($id) use ($service): array {
            $service()->delete(Input::int($id));
            return ['status' => 'deleted'];
        }, access: 'admin');
    }
};
