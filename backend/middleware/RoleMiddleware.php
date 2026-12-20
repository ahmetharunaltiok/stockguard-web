<?php
declare(strict_types=1);
namespace StockGuard\Middleware;
use StockGuard\Services\ApiError;
final class RoleMiddleware
{
    public function __construct(private string $role, private AccessContext $context, private ErrorMiddleware $errors) {}
    public function before(): void
    {
        if (($this->context->user['role'] ?? null) !== $this->role) {
            $this->errors->respond(new ApiError(403, 'Your role cannot perform this action.'), true);
        }
    }
}
