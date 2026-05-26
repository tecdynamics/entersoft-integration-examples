<?php

declare(strict_types=1);

namespace TecDynamics\Entersoft\Resources;

use TecDynamics\Entersoft\EntersoftClient;

/**
 * Inventory / stock helpers.
 *
 * Most channels do not need exact real-time stock — a 5-minute lag is fine
 * for almost every B2C use case and many B2B ones. Use bulkBySkus() on a
 * scheduled job rather than calling Entersoft per page load.
 */
final class Inventory
{
    public function __construct(private readonly EntersoftClient $client)
    {
    }

    /** Return the current available quantity for one SKU. */
    public function forSku(string $sku): float
    {
        $response = $this->client->call('GetStock', ['Sku' => $sku]);
        $row = is_object($response) ? get_object_vars($response) : (array) $response;
        return (float) ($row['Available'] ?? 0.0);
    }

    /**
     * Return current available quantities for a batch of SKUs.
     *
     * Splits the request into chunks of 100 SKUs to avoid SOAP envelope
     * size limits on large stores.
     *
     * @param array<int,string> $skus
     * @return array<string,float> Map of sku => available quantity.
     */
    public function bulkBySkus(array $skus): array
    {
        $out = [];
        foreach (array_chunk(array_values(array_unique($skus)), 100) as $chunk) {
            $response = $this->client->call('GetStockBulk', ['Skus' => $chunk]);
            $rows = is_object($response) ? get_object_vars($response) : (array) $response;
            $rows = $rows['Results'] ?? $rows;

            foreach ((array) $rows as $r) {
                $r = is_object($r) ? get_object_vars($r) : (array) $r;
                if (!empty($r['Sku'])) {
                    $out[(string) $r['Sku']] = (float) ($r['Available'] ?? 0.0);
                }
            }
        }
        return $out;
    }
}
