<?php
declare(strict_types=1);
namespace StockGuard\Dao;
final class MovementDao extends BaseDao
{
    protected const TABLE = 'stock_movements';
    protected const FIELDS = ['product_id', 'user_id', 'direction', 'quantity'];
    public function balances(): array
    {
        $query = $this->pdo->prepare("SELECT product_id, SUM(CASE WHEN direction='in' THEN quantity ELSE -quantity END) AS units FROM stock_movements GROUP BY product_id");
        $query->execute();
        return $query->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public function balance(int $productId): int
    {
        $query = $this->pdo->prepare("SELECT COALESCE(SUM(CASE WHEN direction='in' THEN quantity ELSE -quantity END),0) FROM stock_movements WHERE product_id = ?");
        $query->execute([$productId]);
        return (int)$query->fetchColumn();
    }
}
