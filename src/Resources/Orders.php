<?php

declare(strict_types=1);

namespace TecDynamics\Entersoft\Resources;

use TecDynamics\Entersoft\EntersoftClient;
use TecDynamics\Entersoft\EntersoftException;

/**
 * Sales-order helpers.
 *
 * Order creation is the single most important call to get right: a duplicate
 * post means a duplicate physical despatch. Always pass a stable, unique
 * `externalReference` (your channel's order id) so Entersoft can deduplicate
 * server-side, AND keep your own outbox table so you can replay safely.
 */
final class Orders
{
    public function __construct(private readonly EntersoftClient $client)
    {
    }

    /**
     * Create a sales order in Entersoft.
     *
     * @param array{
     *   externalReference: string,
     *   customerId: string,
     *   currency: string,
     *   lines: array<int, array{sku: string, quantity: int|float, unitPrice?: float, discountPct?: float}>,
     *   shipping?: array<string,mixed>,
     *   notes?: string
     * } $order
     *
     * @return string The Entersoft-assigned order id.
     */
    public function create(array $order): string
    {
        $this->validateOrder($order);

        $response = $this->client->call('CreateOrder', [
            'ExternalReference' => $order['externalReference'],
            'CustomerId'        => $order['customerId'],
            'Currency'          => strtoupper($order['currency']),
            'Lines'             => array_map(
                static fn (array $l) => [
                    'Sku'         => $l['sku'],
                    'Quantity'    => (float) $l['quantity'],
                    'UnitPrice'   => isset($l['unitPrice']) ? (float) $l['unitPrice'] : null,
                    'DiscountPct' => isset($l['discountPct']) ? (float) $l['discountPct'] : 0.0,
                ],
                $order['lines']
            ),
            'Shipping' => $order['shipping'] ?? null,
            'Notes'    => $order['notes'] ?? null,
        ]);

        $row = is_object($response) ? get_object_vars($response) : (array) $response;
        $id  = $row['OrderId'] ?? $row['Id'] ?? null;

        if (!is_string($id) || $id === '') {
            throw new EntersoftException(
                'Entersoft accepted the order but did not return an id.',
                EntersoftException::ERR_PARSE,
                null,
                ['response' => $row]
            );
        }

        return $id;
    }

    /** Cancel an order previously created via `create()`. Idempotent. */
    public function cancel(string $orderId, ?string $reason = null): void
    {
        $this->client->call('CancelOrder', [
            'OrderId' => $orderId,
            'Reason'  => $reason,
        ]);
    }

    /** Fetch the current status of a given order id (Pending|Shipped|Cancelled|…). */
    public function status(string $orderId): ?string
    {
        $response = $this->client->call('GetOrderStatus', ['OrderId' => $orderId]);
        $row = is_object($response) ? get_object_vars($response) : (array) $response;
        return isset($row['Status']) ? (string) $row['Status'] : null;
    }

    private function validateOrder(array $order): void
    {
        foreach (['externalReference', 'customerId', 'currency', 'lines'] as $required) {
            if (!isset($order[$required]) || $order[$required] === '' || $order[$required] === []) {
                throw new EntersoftException(
                    "Order is missing required field: {$required}",
                    EntersoftException::ERR_VALIDATION
                );
            }
        }

        if (!is_array($order['lines']) || count($order['lines']) === 0) {
            throw new EntersoftException(
                'Order must have at least one line.',
                EntersoftException::ERR_VALIDATION
            );
        }

        foreach ($order['lines'] as $i => $line) {
            if (empty($line['sku']) || !isset($line['quantity']) || $line['quantity'] <= 0) {
                throw new EntersoftException(
                    "Order line #{$i} requires a sku and a positive quantity.",
                    EntersoftException::ERR_VALIDATION
                );
            }
        }
    }
}
