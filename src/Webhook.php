<?php

namespace Yupay;

use Yupay\Exceptions\YupayException;

/**
 * Verify and decode incoming Yupay webhooks.
 *
 *   $event = Yupay\Webhook::constructEvent(
 *       file_get_contents('php://input'),
 *       $_SERVER['HTTP_X_YUPAY_SIGNATURE'] ?? '',
 *       getenv('YUPAY_WEBHOOK_SECRET')
 *   );
 *
 * The signature is `t=<unix>,v1=<hex>` where v1 = HMAC-SHA256("<t>.<rawBody>")
 * keyed by your `whsec_…` secret. Always pass the RAW request body.
 */
class Webhook
{
    /** Default replay tolerance, in seconds. */
    public const TOLERANCE = 300;

    /**
     * Verify the signature and return the decoded event payload.
     *
     * @throws YupayException if the signature is missing, stale, or invalid.
     * @return array<string, mixed>
     */
    public static function constructEvent(string $payload, string $sigHeader, string $secret, int $tolerance = self::TOLERANCE): array
    {
        if (! self::verify($payload, $sigHeader, $secret, $tolerance)) {
            throw new YupayException('Invalid Yupay webhook signature.');
        }

        $event = json_decode($payload, true);
        if (! is_array($event)) {
            throw new YupayException('Webhook payload is not valid JSON.');
        }

        return $event;
    }

    /** Constant-time signature check. Returns true only if valid and fresh. */
    public static function verify(string $payload, string $sigHeader, string $secret, int $tolerance = self::TOLERANCE): bool
    {
        [$t, $v1] = self::parse($sigHeader);

        if ($t === null || $v1 === null) {
            return false;
        }
        if ($tolerance > 0 && abs(time() - $t) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $t . '.' . $payload, $secret);

        return hash_equals($expected, $v1);
    }

    /**
     * @return array{0: int|null, 1: string|null} [timestamp, v1]
     */
    private static function parse(string $header): array
    {
        $t = null;
        $v1 = null;

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);
            if ($key === 't' && $value !== null) {
                $t = (int) $value;
            } elseif ($key === 'v1') {
                $v1 = $value;
            }
        }

        return [$t, $v1];
    }
}
