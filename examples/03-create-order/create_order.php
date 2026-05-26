<?php

declare(strict_types=1);

/**
 * Example 03 — Create order.
 *
 * Demonstrates idempotent order creation. The `externalReference` is the key
 * primitive: it must be unique to your channel order AND stable across
 * retries (e.g. "woo-12345", NOT "$timestamp"). If your code crashes between
 * the SOAP call and your local "marked-as-sent" write, the next run with the
 * same externalReference must NOT create a duplicate order in Entersoft.
 *
 *     php examples/03-create-order/create_order.php
 */

require __DIR__ . '/../../vendor/autoload.php';

use TecDynamics\Entersoft\EntersoftClient;
use TecDynamics\Entersoft\EntersoftException;

$env = parse_ini_file(__DIR__ . '/../../.env') ?: [];

$order = [
    'externalReference' => 'demo-' . date('Ymd-His'), // in real code: $wooOrder->id
    'customerId'        => 'CUST-001',
    'currency'          => 'GBP',
    'lines'             => [
        ['sku' => 'SKU-001', 'quantity' => 2, 'unitPrice' => 12.50],
        ['sku' => 'SKU-002', 'quantity' => 1, 'unitPrice' => 49.00, 'discountPct' => 10.0],
    ],
    'shipping' => [
        'Method'   => 'Standard',
        'Address1' => '62 Portman Road',
        'City'     => 'Reading',
        'Postcode' => 'RG30 1EA',
        'Country'  => 'GB',
    ],
    'notes' => 'Created by entersoft-integration-examples demo.',
];

try {
    $client = new EntersoftClient(
        endpoint:        $env['ENTERSOFT_ENDPOINT']         ?? '',
        username:        $env['ENTERSOFT_USERNAME']         ?? '',
        password:        $env['ENTERSOFT_PASSWORD']         ?? '',
        subscriptionKey: $env['ENTERSOFT_SUBSCRIPTION_KEY'] ?? '',
    );

    $orderId = $client->orders()->create($order);
    echo "[OK] Created Entersoft order: {$orderId}" . PHP_EOL;
    echo "     externalReference = {$order['externalReference']}" . PHP_EOL;

    $status = $client->orders()->status($orderId);
    echo "     status = " . ($status ?? '(unknown)') . PHP_EOL;

    exit(0);
} catch (EntersoftException $e) {
    fwrite(STDERR, "[ERR {$e->getCode()}] {$e->getMessage()}" . PHP_EOL);

    if ($e->isRetryable()) {
        fwrite(STDERR, "       (transient — safe to retry with the SAME externalReference)" . PHP_EOL);
    }

    exit(2);
}
