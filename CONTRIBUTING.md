# Contributing

Thanks for your interest — community input is what turns a starter trellis
into a useful reference. The bar for accepting changes is **realistic
patterns, not theoretical ones**: if you've used it in production, we want
to hear about it.

## Reporting issues

Open an issue at https://github.com/tecdynamics/entersoft-integration-examples/issues
and include:

- Your PHP version (`php -v`)
- The example or class you were running
- What you expected to happen vs what actually happened
- The full error message, with **all secrets redacted**

Never paste real credentials, real customer data, real SKUs from a
production catalogue, or full SOAP responses without scrubbing them first.

## Submitting a pull request

1. Fork the repo and create a feature branch from `main`.
2. Keep PRs small and focused — one pattern or fix per PR is ideal.
3. Match the existing code style (strict types, PSR-4, PHP 8.1+ syntax).
4. Update or add documentation when you change behaviour.
5. Add yourself to the author list in `composer.json` if you'd like.

## Scope guidance

In scope:
- New realistic example scripts (e.g. multi-currency order, returns, statements).
- Additional resource helpers (e.g. invoices, despatches, agents).
- Documentation for nuances in specific Entersoft modules.
- Framework-agnostic improvements to error handling, caching, idempotency.

Out of scope:
- Framework-specific adapters (Laravel service provider, WP plugin).
  Those belong in their own repositories that depend on this one.
- Any code that requires a private build of Entersoft or NDA documentation.
- Speculative features without a real production use case.

## Code style

```bash
# Recommended formatting
composer require --dev friendsofphp/php-cs-fixer
vendor/bin/php-cs-fixer fix --rules=@PER-CS2.0
```

## Licence

By contributing you agree your contribution is licensed under the same
[MIT licence](LICENSE) as the rest of the project.
