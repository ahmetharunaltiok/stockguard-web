<?php
declare(strict_types=1);
namespace StockGuard\Services;
use StockGuard\Dao\BaseDao;
abstract class ResourceService
{
    public function __construct(protected BaseDao $dao) {}
    abstract protected function normalize(array $data, ?array $existing): array;
    protected function present(array $row): array { return $row; }
    public function all(): array { return array_map($this->present(...), $this->dao->all()); }
    protected function require(int $id): array
    {
        return $this->dao->find($id) ?? throw new ApiError(404, 'Record not found.');
    }
    public function one(int $id): array { return $this->present($this->require($id)); }
    public function create(array $data): array { return $this->one($this->dao->create($this->normalize($data, null))); }
    public function update(int $id, array $data): array
    {
        $fields = $this->normalize($data, $this->require($id));
        $writable = $fields;
        if (isset($fields['password_hash'])) {
            unset($writable['password_hash']);
            $writable['password'] = true;
        }
        if (!array_intersect_key($data, $writable)) throw new ApiError(400, 'Provide a field to update.');
        $this->dao->update($id, $fields);
        return $this->one($id);
    }
    public function delete(int $id): void
    {
        if (!$this->dao->delete($id)) throw new ApiError(404, 'Record not found.');
    }
}
