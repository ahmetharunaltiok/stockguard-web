<?php
declare(strict_types=1);
namespace StockGuard\Dao;
final class UserDao extends BaseDao
{
    protected const TABLE = 'users';
    protected const FIELDS = ['name', 'email', 'password_hash', 'role'];
    public function byEmail(string $email): ?array
    {
        $query = $this->pdo->prepare('SELECT * FROM users WHERE email = ?');
        $query->execute([$email]);
        return $query->fetch() ?: null;
    }

    public function lockAdmins(): array
    {
        $query = $this->pdo->prepare('SELECT id FROM users WHERE role = ? ORDER BY id FOR UPDATE');
        $query->execute(['admin']);
        return $query->fetchAll();
    }
}
