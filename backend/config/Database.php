<?php
declare(strict_types=1);
namespace StockGuard\Config;
use PDO;
final class Database
{
    public static function connect(array $config): PDO
    {
        $multiStatements = class_exists(\Pdo\Mysql::class) ? \Pdo\Mysql::ATTR_MULTI_STATEMENTS : PDO::MYSQL_ATTR_MULTI_STATEMENTS;
        return new PDO($config['db_dsn'], $config['db_user'], $config['db_password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            $multiStatements => false,
        ]);
    }
}
