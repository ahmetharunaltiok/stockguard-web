<?php
declare(strict_types=1);
namespace StockGuard\Middleware;
use StockGuard\Services\{ApiError, Container, TokenService};

final class AuthMiddleware
{
    public function __construct(private Container $container, private TokenService $tokens, private AccessContext $context, private ErrorMiddleware $errors) {}

    public function before(): void
    {
        try {
            $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
            if (!preg_match('/^Bearer ([A-Za-z0-9._-]{1,2048})$/iD', $header, $parts)) throw new ApiError(401, 'Sign in to continue.');
            $session = $this->tokens->verify($parts[1]);
            $this->context->user = $this->container->resources()['users']->sessionUser($session['id'], $session['version'], $this->tokens);
        } catch (\Throwable $error) { $this->errors->respond($error, true); }
    }
}
