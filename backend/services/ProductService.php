<?php
declare(strict_types=1);
namespace StockGuard\Services;
use StockGuard\Dao\{ProductDao, MovementDao};
final class ProductService extends ResourceService
{
    public function __construct(ProductDao $dao, private MovementDao $movements) { parent::__construct($dao); }
    protected function normalize(array $data, ?array $existing): array
    {
        $d = $data + ($existing ?? []);
        return [
            'sku' => strtoupper(Input::text($d, 'sku', 40)), 'name' => Input::text($d, 'name', 120),
            'category_id' => Input::int($d['category_id'] ?? null), 'supplier_id' => Input::int($d['supplier_id'] ?? null),
            'unit_price' => Input::amount($d['unit_price'] ?? null, 99999999.99),
            'reorder_level' => Input::int(array_key_exists('reorder_level', $d) ? $d['reorder_level'] : 0, 0, 1000000),
        ];
    }
    public function all(): array
    {
        $balances = $this->movements->balances();
        return array_map(static fn(array $row): array => $row + ['stock' => (int)($balances[$row['id']] ?? 0)], parent::all());
    }
    public function one(int $id): array { return parent::one($id) + ['stock' => $this->movements->balance($id)]; }
}
