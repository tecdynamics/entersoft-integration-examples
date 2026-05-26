<?php

declare(strict_types=1);

namespace TecDynamics\Entersoft\Resources;

use TecDynamics\Entersoft\EntersoftClient;

/**
 * Customer-related helpers.
 *
 * Covers the two operations a B2B portal will use on every request:
 *   - finding a customer by their external login identifier
 *   - resolving the customer-specific price for a given SKU
 *
 * Cache aggressively in front of these calls — see docs/architecture.md.
 */
final class Customers
{
    public function __construct(private readonly EntersoftClient $client)
    {
    }

    /** Resolve a customer by their email or B2B account code. */
    public function findByIdentifier(string $identifier): ?array
    {
        $response = $this->client->call('GetCustomerByIdentifier', [
            'Identifier' => $identifier,
        ]);

        $row = is_object($response) ? get_object_vars($response) : (array) $response;
        return $row['Customer'] ?? null;
    }

    /**
     * Return the net price a specific customer would pay for a given SKU.
     *
     * Returns null when no customer-specific rule exists; the caller should
     * then fall back to the catalogue's list price.
     */
    public function priceFor(string $customerId, string $sku, int $quantity = 1): ?float
    {
        $response = $this->client->call('GetCustomerPrice', [
            'CustomerId' => $customerId,
            'Sku'        => $sku,
            'Quantity'   => max(1, $quantity),
        ]);

        $row = is_object($response) ? get_object_vars($response) : (array) $response;
        return isset($row['NetPrice']) ? (float) $row['NetPrice'] : null;
    }

    /** Return the customer's available credit (limit - outstanding balance). */
    public function availableCredit(string $customerId): float
    {
        $response = $this->client->call('GetCustomerCredit', [
            'CustomerId' => $customerId,
        ]);

        $row = is_object($response) ? get_object_vars($response) : (array) $response;
        return (float) ($row['Available'] ?? 0.0);
    }
}
