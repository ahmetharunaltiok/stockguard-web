<?php
declare(strict_types=1);
namespace StockGuard\Services;
final class CategoryService extends ResourceService
{
    protected function normalize(array $data, ?array $existing): array
    {
        return ['name' => Input::text($data + ($existing ?? []), 'name', 100)];
    }
}
