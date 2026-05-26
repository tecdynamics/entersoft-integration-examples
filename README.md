# Entersoft Integration Examples

> Practical, production-tested patterns for integrating [Entersoft Business Suite](https://www.entersoft.gr/) with e-commerce platforms (WooCommerce, Magento, Shopify), B2B portals, custom Laravel/PHP applications and CRM systems.

Published and maintained by [Tec-Dynamics](https://tecdynamics.co.uk), a UK software development company specialising in Entersoft integration for businesses operating between the United Kingdom and Greece.

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![PHP Version](https://img.shields.io/badge/PHP-%3E%3D8.1-777BB4.svg)](https://www.php.net/)
[![Maintained by Tec-Dynamics](https://img.shields.io/badge/maintained%20by-Tec--Dynamics-0066cc)](https://tecdynamics.co.uk/entersoft-integration)

---

## What this repository is

A small, opinionated set of **reference patterns** for connecting external systems to Entersoft Business Suite:

- A reusable PHP client class wrapping authentication and request handling
- Runnable example scripts for the most common integration tasks (product sync, order creation, inventory sync, customer-specific pricing)
- Architecture notes covering caching, queueing, error handling and idempotency
- A short, practical guide to the gotchas we've hit in real client integrations

These examples are **deliberately framework-agnostic** (plain PHP) so they can be lifted directly into Laravel, Symfony, WordPress, custom WooCommerce plugins or standalone CLI workers.

## What this repository is **not**

- Not an official Entersoft SDK. Entersoft does not publish one; the API surface available to you depends on which modules, customisations and web-service endpoints are enabled in **your** Entersoft installation.
- Not a complete data dictionary. Field names, table names and entity shapes vary between Entersoft deployments. The examples show the shape of the conversation, not a canonical schema.
- Not a turnkey integration. Real production integrations need queueing, retry, monitoring, rate limiting, secret management and contract testing on top of the patterns shown here.

If you need an end-to-end Entersoft integration delivered as a fixed-price engagement, [Tec-Dynamics offers this as a service](https://tecdynamics.co.uk/entersoft-integration) from £8,000.

---

## What is Entersoft?

[Entersoft](https://www.entersoft.gr/) is an Athens-headquartered enterprise software vendor whose flagship product, **Entersoft Business Suite**, is an ERP system widely used by wholesale, distribution, retail and manufacturing businesses in Greece, Cyprus, the United Kingdom and the wider EMEA region.

When Entersoft is the system of record for products, pricing, inventory and customer accounts, every customer-facing channel — an online store, a B2B portal, a sales-rep app — needs a reliable integration with Entersoft to surface accurate information and to route orders correctly.

## Common integration shapes

| External system | Typical integration |
|---|---|
| WooCommerce / WordPress | Custom plugin pulling products + inventory from Entersoft on a schedule, pushing orders back as they are placed. |
| Magento / Adobe Commerce | Middleware service mapping Entersoft customer-specific pricing onto Magento price tiers and customer groups. |
| Shopify / Shopify Plus | App or middleware syncing products, inventory and orders bidirectionally. |
| Custom Laravel / Node B2B portal | Direct client-library calls for customer-specific pricing, credit limits, invoices and statements. |
| Marketplaces (Skroutz, BestPrice, etc.) | Outbound product feeds derived from Entersoft + inbound order capture. |

## Repository layout

```
.
├── README.md                       ← you are here
├── LICENSE                         MIT
├── composer.json                   single dependency: ext-soap (already in PHP)
├── .env.example                    placeholder credentials
├── src/
│   ├── EntersoftClient.php         reusable client wrapper
│   ├── EntersoftException.php      typed exception
│   └── Resources/
│       ├── Products.php            product-related helpers
│       ├── Customers.php           customer-related helpers
│       ├── Orders.php              order-related helpers
│       └── Inventory.php           inventory-related helpers
├── examples/
│   ├── 01-connect/                 authenticate + ping
│   ├── 02-fetch-products/          paginated product fetch
│   ├── 03-create-order/            post a new sales order
│   └── 04-inventory-sync/          delta inventory pull
└── docs/
    ├── getting-started.md
    ├── architecture.md
    └── faq.md
```

## Quick start

```bash
git clone https://github.com/tecdynamics/entersoft-integration-examples.git
cd entersoft-integration-examples
composer install
cp .env.example .env
# fill in your Entersoft endpoint URL, username, password, subscription key
php examples/01-connect/connect.php
```

If you see `[OK] Authenticated. Server time: 2026-…` you have a working connection.

## Key patterns covered

- **Auth header injection** for SOAP/REST requests in PHP without leaking credentials into logs.
- **Delta / `modifiedAfter` polling** — never refetch the whole catalogue.
- **Customer-specific pricing** — looking up the right price for a logged-in B2B user.
- **Idempotent order creation** — surviving network blips without double-posting orders.
- **Inventory cadence** — what to sync every minute vs every hour vs daily.
- **Error taxonomy** — distinguishing transient from terminal Entersoft errors and reacting correctly.
- **Currency, VAT and B2B nuances** for UK ↔ Greece trade post-Brexit.

See [`docs/architecture.md`](docs/architecture.md) for the full discussion.

## Used in production by

These examples are distilled from real Entersoft integrations Tec-Dynamics has built and continues to operate:

- **[Zazopoulos SA](https://tecdynamics.co.uk/case-study-zazopoulos-erp)** — wholesale B2B distributor; Entersoft ↔ Laravel B2B portal.
- **[Siganos SA](https://tecdynamics.co.uk/case-study-siganos-erp)** — dual B2B/B2C; Entersoft ↔ WooCommerce.

## Contributing

Bug reports, doc improvements and additional pattern examples are very welcome. See [`CONTRIBUTING.md`](CONTRIBUTING.md).

We deliberately keep the dependency surface minimal (PHP 8.1+, `ext-soap`, no Composer packages required beyond Composer itself for autoloading) so the examples remain useful in every PHP project shape we see in the wild.

## Related reading

- [Tec-Dynamics — Entersoft Integration (UK)](https://tecdynamics.co.uk/entersoft-integration)
- [Tec-Dynamics — How ERP Integration Works](https://tecdynamics.co.uk/guide-how-erp-integration-works)
- [Tec-Dynamics — API Integration Architecture](https://tecdynamics.co.uk/guide-api-integration-architecture)
- [Entersoft official site](https://www.entersoft.gr/)

## License

MIT — see [`LICENSE`](LICENSE).

## Maintainer

[Tec-Dynamics](https://tecdynamics.co.uk) · Reading, United Kingdom · [Wikidata Q139926901](https://www.wikidata.org/wiki/Q139926901)
