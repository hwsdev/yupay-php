<?php

/**
 * Create a charge and print the payment artifact.
 *
 *   YUPAY_API_KEY=yp_live_xxx php examples/charge.php
 */

require __DIR__ . '/../src/Exceptions/YupayException.php';
require __DIR__ . '/../src/Yupay.php';
// (with Composer, replace the two lines above with: require __DIR__ . '/../vendor/autoload.php';)

use Yupay\Yupay;
use Yupay\Exceptions\YupayException;

$yupay = new Yupay(getenv('YUPAY_API_KEY') ?: 'yp_test_xxx', [
    'base_url' => getenv('YUPAY_BASE_URL') ?: 'http://127.0.0.1:8000/api/v1',
]);

try {
    $charge = $yupay->createCharge(
        ['amount' => 50000, 'method' => 'qris'],
        idempotencyKey: 'demo-' . date('Ymd-His'),
    );

    printf("Charge %s — %s\n", $charge['payment_no'], $charge['status']);
    echo "Artifact:\n";
    print_r($charge['artifact']);

    // Later, check status:
    $fresh = $yupay->retrieveCharge($charge['payment_no']);
    printf("Status now: %s\n", $fresh['status']);

    // Balance:
    print_r($yupay->balance());
} catch (YupayException $e) {
    fwrite(STDERR, "Error: {$e->getMessage()} (HTTP {$e->statusCode})\n");
    print_r($e->validationErrors());
    exit(1);
}
