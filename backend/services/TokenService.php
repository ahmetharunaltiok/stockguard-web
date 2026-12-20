<?php
declare(strict_types=1);
namespace StockGuard\Services;
use Firebase\JWT\{JWT, Key};
final class TokenService
{
    public function __construct(private string $secret, private string $issuer) {}

    private function validKey(): string
    {
        if (strlen($this->secret) < 32) throw new ApiError(503, 'Authentication has not been configured.');
        return $this->secret;
    }

    public function passwordVersion(string $hash): string
    {
        return hash_hmac('sha256', 'stockguard-session:' . $hash, $this->validKey());
    }

    public function issue(array $user): string
    {
        $now = time();
        return JWT::encode([
            'iss' => $this->issuer, 'sub' => (string)$user['id'], 'iat' => $now, 'exp' => $now + 3600,
            'ver' => $this->passwordVersion($user['password_hash']),
        ], $this->validKey(), 'HS256');
    }

    public function verify(string $token): array
    {
        $key = $this->validKey();
        try {
            $claims = JWT::decode($token, new Key($key, 'HS256'));
            if (($claims->iss ?? null) !== $this->issuer || !is_int($claims->exp ?? null) || !is_string($claims->ver ?? null)) {
                throw new \UnexpectedValueException('Invalid token claims');
            }
            return ['id' => Input::int($claims->sub ?? null), 'version' => $claims->ver];
        } catch (\UnexpectedValueException | \DomainException | \InvalidArgumentException | ApiError $error) {
            throw new ApiError(401, 'Session expired or invalid. Sign in again.');
        }
    }
}
