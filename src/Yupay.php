<?php

namespace Yupay;

use Yupay\Exceptions\YupayException;

/**
 * Yupay merchant API client (API v1).
 *
 * Zero dependencies — uses ext-curl directly.
 *
 *   $yupay  = new Yupay('yp_live_xxx', ['base_url' => 'https://app.yupay.id/api/v1']);
 *   $charge = $yupay->createCharge(['amount' => 50000, 'method' => 'qris'], 'order-1001');
 *   echo $charge['payment_no'];
 *
 * Every method returns the decoded JSON as an associative array, or throws a
 * {@see YupayException} on a non-2xx response / transport error.
 */
class Yupay
{
    public const VERSION = '1.0.0';

    private string $apiKey;
    private string $baseUrl;
    private int $timeout;

    /**
     * @param string $apiKey  Your `yp_live_…` / `yp_test_…` key.
     * @param array{base_url?: string, timeout?: int} $options
     */
    public function __construct(string $apiKey, array $options = [])
    {
        if ($apiKey === '') {
            throw new YupayException('A Yupay API key is required.');
        }

        $this->apiKey  = $apiKey;
        $this->baseUrl = rtrim($options['base_url'] ?? 'https://app.yupay.id/api/v1', '/');
        $this->timeout = (int) ($options['timeout'] ?? 30);
    }

    /**
     * Create a charge.
     *
     * @param array{amount: int, method: string, channel?: string} $params
     * @param string|null $idempotencyKey  Retry-safe key (e.g. your order id).
     */
    public function createCharge(array $params, ?string $idempotencyKey = null): array
    {
        $headers = $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [];

        return $this->request('POST', '/charges', $params, $headers);
    }

    /** Retrieve a charge by its payment number. */
    public function retrieveCharge(string $paymentNo): array
    {
        return $this->request('GET', '/charges/' . rawurlencode($paymentNo));
    }

    /**
     * Refund a charge. Omit $amount for a full refund.
     */
    public function refundCharge(string $paymentNo, ?int $amount = null, ?string $reason = null): array
    {
        $body = array_filter([
            'amount' => $amount,
            'reason' => $reason,
        ], static fn ($v) => $v !== null);

        return $this->request('POST', '/charges/' . rawurlencode($paymentNo) . '/refund', $body);
    }

    /** Merchant balance: available / unsettled / settling (IDR). */
    public function balance(): array
    {
        return $this->request('GET', '/balance');
    }

    /**
     * List the active provider's payment channels (Tripay-style).
     *
     * @param string|null $category        Filter: qris|va|ewallet|card|paylater|other.
     * @param bool        $includeInactive Include provider-inactive channels (?all=1).
     */
    public function paymentChannels(?string $category = null, bool $includeInactive = false): array
    {
        $query = array_filter([
            'category' => $category,
            'all'      => $includeInactive ? '1' : null,
        ], static fn ($v) => $v !== null);

        return $this->request('GET', '/payment-channels' . ($query ? '?' . http_build_query($query) : ''));
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string>     $headers
     */
    private function request(string $method, string $path, ?array $body = null, array $headers = []): array
    {
        $reqHeaders = [
            'Authorization: Bearer ' . $this->apiKey,
            'Accept: application/json',
            'User-Agent: yupay-php/' . self::VERSION,
        ];
        foreach ($headers as $name => $value) {
            $reqHeaders[] = "{$name}: {$value}";
        }

        $ch = curl_init();
        $opts = [
            CURLOPT_URL            => $this->baseUrl . $path,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
        ];

        if ($body !== null && $method !== 'GET') {
            $reqHeaders[] = 'Content-Type: application/json';
            $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        $opts[CURLOPT_HTTPHEADER] = $reqHeaders;
        curl_setopt_array($ch, $opts);

        $raw = curl_exec($ch);

        if ($raw === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new YupayException("Yupay request failed: {$error}");
        }

        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode((string) $raw, true);
        if (! is_array($data)) {
            $data = [];
        }

        if ($status < 200 || $status >= 300) {
            $message = $data['message'] ?? $data['error'] ?? "Yupay API error (HTTP {$status}).";
            throw new YupayException($message, $status, $data);
        }

        return $data;
    }
}
