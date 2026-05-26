# Architecture & production patterns

These are the patterns Tec-Dynamics uses in production Entersoft integrations.
None of them are Entersoft-specific in principle — they apply to any
integration between a customer-facing channel and a system of record — but
each has bitten us at least once on real client work, so they earn their
place.

## 1 · The three sync cadences

For most Entersoft → channel integrations, three independent cadences work
best:

| Data | Direction | Cadence | Rationale |
|---|---|---|---|
| **Inventory / stock** | Entersoft → channel | every 5–15 min | High volatility, low complexity. Bulk pull, full overwrite per SKU. |
| **Products / pricing** | Entersoft → channel | every 30–60 min, delta-only | Lower volatility, higher complexity (translations, images, attributes). |
| **Orders** | Channel → Entersoft | on event, via outbox | Each order is unique and customer-facing — never batch, never lose. |

Status/shipment updates flow back the other way on the same cadence as
inventory.

## 2 · Caching customer-specific prices

Customer-specific pricing in Entersoft is computed by a chain of rules
(customer group, agreement, volume bracket, promotion). The query is not
cheap, and a logged-in B2B user hitting a product list page can easily
trigger hundreds of lookups in a second.

**Pattern:** wrap `Customers::priceFor()` in a per-request memoiser and a
per-customer-per-day cache. The day boundary is usually fine because
Entersoft pricing rules rarely flip mid-day; bust the cache on
`ProductsModifiedAfter` results that touch the SKU.

```php
$key = "es:price:{$customerId}:{$sku}:{$qty}:" . date('Ymd');
$price = $cache->remember($key, 86400, function () use ($client, $customerId, $sku, $qty) {
    return $client->customers()->priceFor($customerId, $sku, $qty);
});
```

## 3 · Idempotent order creation

Always pass a stable `externalReference` (your channel order id). Always
record `(externalReference, entersoftOrderId, sentAt)` in a local outbox
table before considering the send complete. If anything between "Entersoft
returned 200" and "we wrote to the outbox" fails, the next retry must hit
the SAME externalReference, which Entersoft can deduplicate server-side.

If your Entersoft install does not deduplicate by externalReference, do it
yourself: `SELECT 1 FROM outbox WHERE external_reference = ? AND sent_at IS NOT NULL`
before posting.

## 4 · Error taxonomy

`EntersoftException` exposes a typed `code`:

| Code | Meaning | Retry? |
|---|---|---|
| `ERR_TRANSPORT` | TCP/TLS/DNS/timeout | yes, with backoff |
| `ERR_THROTTLED` | Rate-limited by Entersoft | yes, with backoff |
| `ERR_AUTH` | Credentials rejected | no — page on-call |
| `ERR_VALIDATION` | Local data was bad | no — fix the caller |
| `ERR_REMOTE` | Entersoft SOAP fault | no — log + alert |
| `ERR_PARSE` | Response unparseable | no — investigate |

`EntersoftException::isRetryable()` collapses this into a single boolean for
queue workers.

## 5 · Where to do the work

A surprisingly common mistake is putting Entersoft calls inside web request
handlers. Don't. The pattern that scales:

```
┌──────────────┐  enqueue   ┌──────────┐  call  ┌───────────┐
│ Web request  │ ─────────► │  Queue   │ ─────► │ Entersoft │
└──────────────┘            │  worker  │        └───────────┘
                            └──────────┘
       │
       ▼
  Read-only cache
  populated by sync
```

Web requests read from a local cache (Redis, MySQL); queue workers do every
write to and read from Entersoft. This keeps Entersoft outages out of your
customer-facing latency budget.

## 6 · UK ↔ Greece nuances

- **VAT**: GB and EL VAT regimes diverged after Brexit; treat them as
  separate tax classes on the channel side and let Entersoft compute the
  actual rate per order line.
- **Currency**: most Entersoft installs in Greece run base currency EUR but
  may have GBP price lists for UK customers. Always pass `currency`
  explicitly on order creation; do not rely on a default.
- **Postcodes**: validate UK postcodes client-side before sending; Entersoft
  customer-master rejections on postcode format are a common cause of
  silently-stuck orders.

## 7 · Monitoring

Two metrics are worth alerting on from day one:

- **Order outbox lag** — count of `outbox` rows where `sent_at IS NULL AND
  created_at < now() - interval 5 minute`. Should be 0.
- **Inventory staleness** — `max(now() - last_synced_at)` across active
  SKUs. Should be under your sync cadence + 50%.

Everything else can wait.

---

If this list reads like "things we wish we'd known up front" — that's because
it is. If there's a pattern you've found valuable that isn't here, please
[open a PR](https://github.com/tecdynamics/entersoft-integration-examples/pulls).
