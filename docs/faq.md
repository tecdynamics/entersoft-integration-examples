# FAQ

### Is this an official Entersoft SDK?

No. Entersoft does not publish an official PHP SDK. These examples are
patterns we have evolved on real client integrations, published under MIT
in case they save someone else time.

### Will this work with my Entersoft installation out of the box?

The connection pattern, error handling, idempotency and caching guidance
will. The exact SOAP operation names will not — every Entersoft install
exposes a slightly different set of web-service operations depending on the
modules and customisations enabled. See step 4 of
[`getting-started.md`](getting-started.md) for the small adjustments
required.

### Does it support REST as well as SOAP?

Newer Entersoft deployments expose a REST/JSON surface alongside SOAP. The
shape of the client class would change, but the resource layer, error
taxonomy and architectural patterns in `docs/architecture.md` apply
unchanged.

### Why no Symfony/Laravel framework integration?

Deliberately. We want the examples to be liftable into WordPress plugins,
standalone CLI workers and bespoke PHP apps without dragging a framework
along. Framework adapters belong in downstream repos.

### Why no PHPUnit tests?

The example SOAP calls require a live Entersoft endpoint, which can't ship
in CI. A future revision will include a `MockEntersoftClient` and unit
tests around the resource layer. PRs welcome.

### Can I use this in production?

The patterns yes; the example scripts no. The scripts skip retry policy,
metrics, secret rotation, structured logging and queue integration — all of
which you need for production. Treat the examples as a starting trellis,
not a finished plant.

### I run Entersoft and want to commission an integration.

[Get in touch with Tec-Dynamics](https://tecdynamics.co.uk/entersoft-integration).
A typical end-to-end Entersoft → e-commerce integration is a 4–8 week,
fixed-price engagement.

### Found a bug or a missing pattern?

[Open an issue](https://github.com/tecdynamics/entersoft-integration-examples/issues)
or a PR. Real-world feedback from other Entersoft integrators is the most
valuable thing this repo can collect.
