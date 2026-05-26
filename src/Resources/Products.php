<?php

declare(strict_types=1);

namespace TecDynamics\Entersoft\Resources;

use Generator;
use TecDynamics\Entersoft\EntersoftClient;

/**
 * Product-related helpers.
 *
 * The query names below ("GetProducts", "ProductsModifiedAfter") are
 * placeholders; replace them with the operations your Entersoft install
 * actually exposes (often a single "ExecuteQuery" entry-point that takes
 * a query name + parameters).
 */
final class Products
{
    public function __construct(private readonly EntersoftClient $client)
    {
    }

    /**
     * Fetch a single page of products.
     *
     * @param int $page 1-based page number.
     * @param int $pageSize Rows per page.
     * @return array<int,array<string,mixed>>
     */
    public function page(int $page = 1, int $pageSize = 200): array
    {
        $response = $this->client->call('GetProducts', [
            'Page'     => max(1, $page),
            'PageSize' => max(1, min(1000, $pageSize)),
        ]);

        return $this->normalise($response);
    }

    /**
     * Iterate the whole catalogue, page by page, as a generator.
     *
     * Useful for full re-sync jobs without loading the entire catalogue
     * into memory. Stops when a page returns fewer rows than $pageSize.
     *
     * @return Generator<int,array<string,mixed>>
     */
    public function all(int $pageSize = 200): Generator
    {
        $page = 1;
        do {
            $rows = $this->page($page, $pageSize);
            foreach ($rows as $row) {
                yield $row;
            }
            $page++;
        } while (count($rows) === $pageSize);
    }

    /**
     * Fetch only products modified after a given UTC timestamp.
     * Always prefer this over `all()` for scheduled syncs.
     */
    public function modifiedAfter(\DateTimeInterface $since, int $pageSize = 200): Generator
    {
        $page = 1;
        do {
            $response = $this->client->call('ProductsModifiedAfter', [
                'Since'    => $since->format(DATE_ATOM),
                'Page'     => $page,
                'PageSize' => $pageSize,
            ]);
            $rows = $this->normalise($response);
            foreach ($rows as $row) {
                yield $row;
            }
            $page++;
        } while (count($rows) === $pageSize);
    }

    /** Fetch one product by SKU (or whatever your install uses as the natural key). */
    public function findBySku(string $sku): ?array
    {
        $response = $this->client->call('GetProductBySku', ['Sku' => $sku]);
        $rows = $this->normalise($response);
        return $rows[0] ?? null;
    }

    /**
     * Coerce a SOAP response into a plain array<int, array<string,mixed>>.
     * Handles the typical PHP SOAP quirks: single-row responses come back as
     * an object instead of an array of one.
     */
    private function normalise(mixed $response): array
    {
        $rows = is_object($response) ? get_object_vars($response) : (array) $response;
        $rows = $rows['Results'] ?? $rows['return'] ?? $rows;

        if (is_object($rows)) {
            $rows = [$rows];
        }

        return array_map(
            static fn ($r) => is_object($r) ? get_object_vars($r) : (array) $r,
            (array) $rows
        );
    }
}
