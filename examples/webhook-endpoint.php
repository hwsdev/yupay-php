<?php

/**
 * Plain-PHP webhook receiver. Point your Yupay endpoint at this URL.
 *
 * Set YUPAY_WEBHOOK_SECRET (the whsec_… shown when you created the endpoint).
 */

require __DIR__ . '/../src/Exceptions/YupayException.php';
require __DIR__ . '/../src/Webhook.php';
// (with Composer: require __DIR__ . '/../vendor/autoload.php';)

use Yupay\Webhook;
use Yupay\Exceptions\YupayException;

// 1. Read the RAW body — required for signature verification.
$payload = file_get_contents('php://input');
$sig     = $_SERVER['HTTP_X_YUPAY_SIGNATURE'] ?? '';
$secret  = getenv('YUPAY_WEBHOOK_SECRET') ?: '';

// 2. Verify + decode.
try {
    $event = Webhook::constructEvent($payload, $sig, $secret);
} catch (YupayException $e) {
    http_response_code(400);
    exit('invalid signature');
}

// 3. Dedupe — Yupay delivers at least once. Skip if you've seen this id.
//    if (already_processed($event['id'])) { http_response_code(200); exit('ok'); }

// 4. Handle the event. Keep it fast; offload heavy work to a queue.
switch ($event['event']) {
    case 'payment.succeeded':
        $payment = $event['data'];
        // mark_order_paid($payment['payment_no'], $payment['amount']);
        error_log("Paid: {$payment['payment_no']} Rp{$payment['amount']}");
        break;

    default:
        // ignore unsubscribed / future events
        break;
}

// 5. Acknowledge.
http_response_code(200);
echo 'ok';
