<?php

declare(strict_types=1);

/**
 * Example 01 — Connect.
 *
 * Loads connection settings from .env, builds an EntersoftClient and pings
 * the service. Run from the repo root:
 *
 *     php examples/01-connect/connect.php
 *
 * Expected output on success:
 *     [OK] Connected to Entersoft at https://...
 */

require __DIR__ . '/../../vendor/autoload.php';

use TecDynamics\Entersoft\EntersoftClient;
use TecDynamics\Entersoft\EntersoftException;

$env = loadEnv(__DIR__ . '/../../.env');

try {
    $client = new EntersoftClient(
        endpoint:        $env['ENTERSOFT_ENDPOINT']         ?? '',
        username:        $env['ENTERSOFT_USERNAME']         ?? '',
        password:        $env['ENTERSOFT_PASSWORD']         ?? '',
        subscriptionKey: $env['ENTERSOFT_SUBSCRIPTION_KEY'] ?? '',
        timeoutSeconds:  (int) ($env['ENTERSOFT_TIMEOUT']   ?? 30),
        debug:           filter_var($env['ENTERSOFT_DEBUG'] ?? 'false', FILTER_VALIDATE_BOOL),
    );

    if ($client->ping()) {
        echo "[OK] Connected to Entersoft at {$env['ENTERSOFT_ENDPOINT']}" . PHP_EOL;
        exit(0);
    }

    fwrite(STDERR, "[FAIL] Ping returned false. Check credentials and endpoint." . PHP_EOL);
    exit(1);
} catch (EntersoftException $e) {
    fwrite(STDERR, "[ERR {$e->getCode()}] {$e->getMessage()}" . PHP_EOL);
    exit(2);
}

/**
 * Minimal .env loader so the examples have zero Composer dependencies
 * beyond Composer's autoloader itself. Do NOT use this in production —
 * prefer vlucas/phpdotenv or symfony/dotenv.
 *
 * @return array<string,string>
 */
function loadEnv(string $path): array
{
    if (!is_readable($path)) {
        fwrite(STDERR, "[WARN] {$path} not found — copy .env.example to .env and fill it in." . PHP_EOL);
        return [];
    }

    $out = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(ltrim($line), '#')) {
            continue;
        }
        [$k, $v] = array_pad(explode('=', $line, 2), 2, '');
        $out[trim($k)] = trim($v, " \t\"'");
    }
    return $out;
}
