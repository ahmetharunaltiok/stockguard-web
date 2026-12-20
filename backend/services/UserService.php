<?php
declare(strict_types=1);
namespace StockGuard\Services;
use StockGuard\Dao\UserDao;
use PDO;
final class UserService extends ResourceService
{
    public function __construct(private UserDao $users, private PDO $pdo) { parent::__construct($users); }
    protected function present(array $row): array
    {
        unset($row['password_hash']);
        return $row;
    }

    protected function normalize(array $data, ?array $existing): array
    {
        $d = $data + ($existing ?? []);
        $fields = ['name' => Input::text($d, 'name', 100), 'email' => Input::email($d),
            'role' => Input::one(array_key_exists('role', $d) ? $d['role'] : 'staff', ['admin', 'staff'])];
        if ($existing === null || array_key_exists('password', $data)) {
            $fields['password_hash'] = password_hash(Input::password($data), PASSWORD_DEFAULT);
        }
        return $fields;
    }

    public function register(array $data): array
    {
        return $this->create([
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'password' => $data['password'] ?? null,
            'role' => 'staff',
        ]);
    }

    public function authenticate(array $data, TokenService $tokens): array
    {
        $user = $this->users->byEmail(Input::email($data));
        $password = $data['password'] ?? '';
        $hash = $user['password_hash'] ?? '$2y$10$1A9qfNrYE/SyRhWjo8KX2uvxh1TY.ErCs3zCHXXnkOQsJo5x4KncW';
        if (!is_string($password) || strlen($password) > 72 || str_contains($password, "\0") || !password_verify($password, $hash) || !$user) {
            throw new ApiError(401, 'Incorrect email or password.');
        }
        return ['token' => $tokens->issue($user), 'user' => $this->present($user)];
    }

    public function sessionUser(int $id, string $version, TokenService $tokens): array
    {
        $user = $this->users->find($id);
        if (!$user || !hash_equals($tokens->passwordVersion($user['password_hash']), $version)) {
            throw new ApiError(401, 'Session expired or invalid. Sign in again.');
        }
        return $this->present($user);
    }

    private function change(int $id, callable $operation, ?array $data): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $admins = $this->users->lockAdmins();
            $old = $this->require($id);
            if ($old['role'] === 'admin' && count($admins) < 2 && ($data === null || ($data['role'] ?? 'admin') !== 'admin')) {
                throw new ApiError(409, 'Keep at least one administrator.');
            }
            $result = $operation();
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
    }
    public function update(int $id, array $data): array { return $this->change($id, fn() => parent::update($id, $data), $data); }
    public function delete(int $id): void { $this->change($id, fn() => parent::delete($id), null); }
}
