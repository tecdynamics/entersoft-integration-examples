<?php

declare(strict_types=1);

/**
 * Example 02 — Fetch products.
 *
 * Streams the catalogue page-by-page from Entersoft and prints a one-line
 * summary per product. Demonstrates the "modifiedAfter" delta pattern as
 * well — never refetch the whole catalogue on a schedule.
 *
 *     php examples/02-fetch-products/fetch_products.php
 *     php examples/02-fetch-products/fetch_products.php --since=2026-05-01
 */

require __DIR__ . '/../../vendor/autoload.php';

use TecDynamics\Entersoft\EntersoftClient;
use TecDynamics\Entersoft\EntersoftException;

$env  = parse_ini_file(__DIR__ . '/../../.env') ?: [];
$opts = getopt('', ['since::']);

try {
    $client = new EntersoftClient(
        endpoint:        $env['ENTERSOFT_ENDPOINT']         ?? '',
        username:        $env['ENTERSOFT_USERNAME']         ?? '',
        password:        $env['ENTERSOFT_PASSWORD']         ?? '',
        subscriptionKey: $env['ENTERSOFT_SUBSCRIPTION_KEY'] ?? '',
    );

    $products = $client->products();
    $iterator = isset($opts['since'])
        ? $products->modifiedAfter(new DateTimeImmutable($opts['since']))
        : $products->all((int) ($env['ENTERSOFT_PAGE_SIZE'] ?? 200));

    $count = 0;
    foreach ($iterator as $p) {
        $count++;
        printf(
            "%-20s %-50s %8.2f %s%s",
            $p['Sku']         ?? '?',
            mb_substr($p['Name'] ?? '?', 0, 50),
            (float) ($p['ListPrice'] ?? 0),
            $p['Currency']    ?? '?',
            PHP_EOL
        );

        if ($count >= 25) {
            echo "… (showing first 25 only)" . PHP_EOL;
            break;
        }
    }

    echo PHP_EOL . "Fetched {$count} product(s)." . PHP_EOL;
    exit(0);
} catch (EntersoftException $e) {
    fwrite(STDERR, "[ERR {$e->getCode()}] {$e->getMessage()}" . PHP_EOL);
    exit(2);
}
