<?php
declare(strict_types=1);
namespace StockGuard\Services;
final class InventoryService
{
    public static function dashboard(array $resources): array
    {
        $products = $resources['products']->all();
        $low = array_values(array_filter($products, static fn(array $row): bool => $row['stock'] <= $row['reorder_level']));
        return [
            'products' => count($products), 'categories' => count($resources['categories']->all()),
            'suppliers' => count($resources['suppliers']->all()), 'low_stock' => count($low), 'alerts' => $low,
        ];
    }
}
