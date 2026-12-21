<?php
declare(strict_types=1);
namespace StockGuard\Services;
use StockGuard\Dao\{ProductDao, MovementDao};
use PDO;
final class MovementService extends ResourceService
{
    public function __construct(MovementDao $dao, private ProductDao $products, private PDO $pdo)
    {
        parent::__construct($dao);
    }

    protected function normalize(array $data, ?array $existing): array
    {
        $d = $data + ($existing ?? []);
        return [
            'product_id' => Input::int($d['product_id'] ?? null),
            'user_id' => Input::int($d['user_id'] ?? null),
            'direction' => Input::one($d['direction'] ?? null, ['in', 'out']),
            'quantity' => Input::int($d['quantity'] ?? null, 1, 1000000),
        ];
    }

    private function write(int $product, callable $operation): mixed
    {
        $this->pdo->beginTransaction();
        try {
            if (!$this->products->lock($product)) throw new ApiError(400, 'Select an existing product.');
            $result = $operation();
            if ($this->dao->balance($product) < 0) throw new ApiError(409, 'The movement would leave stock below zero.');
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
    }

    public function create(array $data): array
    {
        return $this->write(Input::int($data['product_id'] ?? null), fn() => parent::create($data));
    }

    public function update(int $id, array $data): array
    {
        $product = (int)$this->require($id)['product_id'];
        unset($data['product_id'], $data['user_id']);
        return $this->write($product, fn() => parent::update($id, $data));
    }

    public function delete(int $id): void
    {
        $product = (int)$this->require($id)['product_id'];
        $this->write($product, fn() => parent::delete($id));
    }
}
