<?php
declare(strict_types=1);
namespace StockGuard\Services;
use StockGuard\Config\Database;
use StockGuard\Dao\{UserDao, CategoryDao, SupplierDao, ProductDao, MovementDao};
use PDO;
final class Container
{
    private ?PDO $pdo = null;
    private ?array $services = null;

    public function __construct(public readonly array $config) {}
    public function pdo(): PDO { return $this->pdo ??= Database::connect($this->config); }

    public function resources(): array
    {
        if ($this->services !== null) return $this->services;
        $pdo = $this->pdo();
        $products = new ProductDao($pdo);
        $movements = new MovementDao($pdo);
        return $this->services = [
            'products' => new ProductService($products, $movements),
            'categories' => new CategoryService(new CategoryDao($pdo)),
            'suppliers' => new SupplierService(new SupplierDao($pdo)),
            'movements' => new MovementService($movements, $products, $pdo),
            'users' => new UserService(new UserDao($pdo), $pdo),
        ];
    }
}
