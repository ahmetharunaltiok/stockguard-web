<?php
declare(strict_types=1);
namespace StockGuard\Dao;
use PDO;
use InvalidArgumentException;
abstract class BaseDao
{
    protected const TABLE = '';
    protected const FIELDS = [];

    public function __construct(protected PDO $pdo) {}

    public function all(): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM ' . static::TABLE . ' ORDER BY id');
        $statement->execute();
        return $statement->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM ' . static::TABLE . ' WHERE id = ?');
        $statement->execute([$id]);
        return $statement->fetch() ?: null;
    }

    private function columns(array $data): array
    {
        $columns = array_keys($data);
        if (!$columns || array_diff($columns, static::FIELDS)) {
            throw new InvalidArgumentException('Unexpected DAO fields');
        }
        return $columns;
    }

    public function create(array $data): int
    {
        $columns = $this->columns($data);
        $params = implode(', ', array_fill(0, count($columns), '?'));
        $statement = $this->pdo->prepare('INSERT INTO ' . static::TABLE . ' (' . implode(', ', $columns) . ') VALUES (' . $params . ')');
        $statement->execute(array_values($data));
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $sets = implode(', ', array_map(static fn(string $column): string => "$column = ?", $this->columns($data)));
        $statement = $this->pdo->prepare('UPDATE ' . static::TABLE . ' SET ' . $sets . ' WHERE id = ?');
        $statement->execute([...array_values($data), $id]);
    }

    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM ' . static::TABLE . ' WHERE id = ?');
        $statement->execute([$id]);
        return $statement->rowCount() === 1;
    }
}
