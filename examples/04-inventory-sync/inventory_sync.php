<?php

declare(strict_types=1);

/**
 * Example 04 — Inventory sync.
 *
 * Pulls current stock levels for a list of SKUs in batches of 100 and prints
 * what your downstream system would write. Intended to be wrapped in a cron
 * job or a queue worker that runs every 5–15 minutes.
 *
 *     php examples/04-inventory-sync/inventory_sync.php SKU-001 SKU-002 SKU-003
 */

require __DIR__ . '/../../vendor/autoload.php';

use TecDynamics\Entersoft\EntersoftClient;
use TecDynamics\Entersoft\EntersoftException;

$env  = parse_ini_file(__DIR__ . '/../../.env') ?: [];
$skus = array_slice($argv, 1);

if ($skus === []) {
    // Default demo set; replace with a real source-of-truth SKU list
    // (e.g. SELECT sku FROM wp_postmeta WHERE meta_key = '_sku').
    $skus = ['SKU-001', 'SKU-002', 'SKU-003', 'SKU-004', 'SKU-005'];
    echo "[info] no SKUs supplied; using demo set." . PHP_EOL;
}

try {
    $client = new EntersoftClient(
        endpoint:        $env['ENTERSOFT_ENDPOINT']         ?? '',
        username:        $env['ENTERSOFT_USERNAME']         ?? '',
        password:        $env['ENTERSOFT_PASSWORD']         ?? '',
        subscriptionKey: $env['ENTERSOFT_SUBSCRIPTION_KEY'] ?? '',
    );

    $started = microtime(true);
    $stock   = $client->inventory()->bulkBySkus($skus);
    $elapsed = number_format((microtime(true) - $started) * 1000, 1);

    foreach ($skus as $sku) {
        printf("  %-20s available = %8.2f%s", $sku, $stock[$sku] ?? 0.0, PHP_EOL);
    }

    echo PHP_EOL . "[OK] Synced " . count($skus) . " SKU(s) in {$elapsed} ms." . PHP_EOL;
    exit(0);
} catch (EntersoftException $e) {
    fwrite(STDERR, "[ERR {$e->getCode()}] {$e->getMessage()}" . PHP_EOL);
    exit(2);
}
