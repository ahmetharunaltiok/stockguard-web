<?php
declare(strict_types=1);
namespace StockGuard\Dao;
final class ProductDao extends BaseDao
{
    protected const TABLE = 'products';
    protected const FIELDS = ['sku', 'name', 'category_id', 'supplier_id', 'unit_price', 'reorder_level'];
    public function lock(int $id): bool
    {
        $query = $this->pdo->prepare('SELECT id FROM products WHERE id = ? FOR UPDATE');
        $query->execute([$id]);
        return $query->fetchColumn() !== false;
    }
}
