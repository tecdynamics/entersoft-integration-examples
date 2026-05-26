# Getting Started

This guide walks through running the examples against a real Entersoft installation.

## Prerequisites

| Requirement | Why |
|---|---|
| PHP **8.1 or later** with `ext-soap` and `ext-json` enabled | The client uses SOAP 1.2 and modern PHP syntax (readonly, named args, match). |
| Composer | Used for PSR-4 autoloading only; no runtime packages are installed. |
| A reachable Entersoft endpoint | Usually a WCF/SOAP service URL ending in `.svc`. |
| Credentials | Username, password and subscription key issued by your Entersoft administrator. |

## 1 · Install

```bash
git clone https://github.com/tecdynamics/entersoft-integration-examples.git
cd entersoft-integration-examples
composer install
```

> `composer install` only installs the Composer autoloader; the runtime
> requirements are PHP and the `soap` extension, both of which ship with
> standard PHP builds.

## 2 · Configure

```bash
cp .env.example .env
```

Edit `.env` and fill in the four mandatory values:

```ini
ENTERSOFT_ENDPOINT=https://your-entersoft-host.example.com/Services/PublicQuery.svc
ENTERSOFT_USERNAME=your-user
ENTERSOFT_PASSWORD=your-password
ENTERSOFT_SUBSCRIPTION_KEY=your-subscription-key
```

Confirm the file is not tracked by git (`.env` is in `.gitignore`).

## 3 · Smoke-test the connection

```bash
php examples/01-connect/connect.php
```

Expected:

```
[OK] Connected to Entersoft at https://your-entersoft-host.example.com/Services/PublicQuery.svc
```

If you see `[ERR 3]` you have an authentication problem. If you see `[ERR 1]`
you have a network problem (firewall, DNS, expired TLS cert).

## 4 · Map the placeholder operations

The examples use generic operation names (`GetProducts`, `CreateOrder`,
`GetStockBulk`, …). Your Entersoft install almost certainly exposes a
single entry-point (commonly `ExecuteQuery` or `ExecuteCommand`) which
takes a named query and a parameter envelope. Adjust `src/Resources/*.php`
to call your real operations:

```php
// before
$this->client->call('GetProducts', [
    'Page' => $page,
    'PageSize' => $pageSize,
]);

// after — typical Entersoft pattern
$this->client->call('ExecuteQuery', [
    'QueryName' => 'ESDIPublic_Products',
    'Params'    => ['Page' => $page, 'PageSize' => $pageSize],
]);
```

The `AuthHeader` shape in `EntersoftClient::attachAuthHeader()` likewise
needs to match your WSDL's declared namespace and element name. Open the
WSDL in a browser to see the exact `<wsdl:message>` elements you must build.

## 5 · Wire it into your application

The `EntersoftClient` is a plain PHP class with no framework coupling:

- **Laravel** — register it as a singleton in a service provider, bind to env config, and inject it into your jobs and controllers.
- **Symfony** — declare it as a service with the env() arguments wired in.
- **WordPress** — instantiate it once per request from a small autoloader bootstrap; consider a transient cache for catalogue reads.
- **CLI worker** — instantiate per job, never share between processes.

See [`architecture.md`](architecture.md) for the production patterns we use.
