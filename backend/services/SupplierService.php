<?php
declare(strict_types=1);
namespace StockGuard\Services;
final class SupplierService extends ResourceService
{
    protected function normalize(array $data, ?array $existing): array
    {
        $data += $existing ?? [];
        $phone = array_key_exists('phone', $data) ? $data['phone'] : '';
        if (!is_string($phone) || strlen($phone) > 40) throw new ApiError(400, 'Invalid telephone number.');
        return ['name' => Input::text($data, 'name', 100), 'email' => Input::email($data), 'phone' => trim($phone)];
    }
}
