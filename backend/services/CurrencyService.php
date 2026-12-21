<?php
declare(strict_types=1);
namespace StockGuard\Services;
final class CurrencyService
{
    public function __construct(private string $endpoint) {}

    public function convert(array $query): array
    {
        $amount = Input::amount($query['amount'] ?? null, 1000000, 0.01);
        $target = Input::one($query['target'] ?? null, ['USD','GBP','CHF','TRY']);
        $destination = rtrim($this->endpoint, '/') . '/EUR/' . $target;
        Log::write('info', 'currency_call', ['base' => 'EUR', 'target' => $target]);
        try {
            $handle = curl_init($destination);
            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 4,
                CURLOPT_PROTOCOLS_STR => 'HTTPS', CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);
            $body = curl_exec($handle);
            $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            $data = $body === false ? null : json_decode($body, true);
            $date = $data['date'] ?? null;
            $rate = $data['rate'] ?? null;
            if ($status !== 200 || ($data['base'] ?? null) !== 'EUR' || ($data['quote'] ?? null) !== $target
                || !is_string($date) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
                || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])
                || !is_numeric($rate) || (float)$rate <= 0 || !is_finite((float)$amount * (float)$rate)) {
                throw new \RuntimeException('Unexpected provider response');
            }
            return ['amount' => $amount, 'base' => 'EUR', 'target' => $target, 'rate' => (float)$data['rate'],
                'converted' => round((float)$amount * (float)$data['rate'], 2), 'date' => $data['date']];
        } catch (\Throwable $error) {
            Log::write('error', 'currency_failure', ['type' => $error::class, 'target' => $target]);
            throw new ApiError(503, 'Exchange rates are temporarily unavailable. Inventory is still available.');
        }
    }
}
