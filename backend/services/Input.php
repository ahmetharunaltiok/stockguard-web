<?php
declare(strict_types=1);
namespace StockGuard\Services;
final class Input
{
    public static function text(array $data, string $key, int $max): string
    {
        $value = $data[$key] ?? null;
        if (!is_string($value) || trim($value) === '' || strlen($value) > $max) {
            throw new ApiError(400, "$key is required and must not exceed $max bytes.");
        }
        return trim($value);
    }

    public static function email(array $data): string
    {
        $email = strtolower(self::text($data, 'email', 254));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ApiError(400, 'Enter a valid email address.');
        }
        return $email;
    }

    public static function int(mixed $value, int $min = 1, int $max = 2147483647): int
    {
        $result = (is_string($value) || is_int($value)) ? filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]) : false;
        if ($result === false) throw new ApiError(400, "Expected an integer between $min and $max.");
        return $result;
    }

    public static function amount(mixed $value, float $max, float $min = 0): string
    {
        if ((!is_string($value) && !is_int($value) && !is_float($value))
            || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', (string)$value)
            || (float)$value < $min || (float)$value > $max) {
            throw new ApiError(400, "Expected an amount from $min to $max with up to two decimals.");
        }
        return number_format((float)$value, 2, '.', '');
    }

    public static function one(mixed $value, array $choices): string
    {
        if (!in_array($value, $choices, true)) throw new ApiError(400, 'Unsupported option.');
        return $value;
    }

    public static function password(array $data): string
    {
        $value = $data['password'] ?? null;
        if (!is_string($value) || strlen($value) < 8 || strlen($value) > 72 || str_contains($value, "\0")) {
            throw new ApiError(400, 'Password must be between 8 and 72 bytes.');
        }
        return $value;
    }
}
