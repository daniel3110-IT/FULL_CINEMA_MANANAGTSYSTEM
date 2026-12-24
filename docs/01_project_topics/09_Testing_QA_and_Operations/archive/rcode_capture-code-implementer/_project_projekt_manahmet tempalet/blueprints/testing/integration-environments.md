<!-- tier: -,-,T3,T4 | deps: - | load-when: Tier 3+ / multi-service | acceptance: integration env reproducible; suite green in container -->

# Blueprint — Isolated Integration Test Environments

> **Problem it solves:** "works locally, fails integrated" and half-initialised
> containers poisoning subsequent runs. **Rule:** spin up real dependencies in an
> isolated, disposable environment, run the integration suite against them, tear down.

## 1. Principles

- **Real dependencies, not mocks** for integration level (DB, broker, cache, auth).
- **Disposable**: `up` from clean, run, `down -v` — no state leaks between runs.
- **Isolated**: separate network/volumes/ports from the developer's working stack.
- **Reproducible**: pinned image tags (never `:latest` in test), seeded deterministically.
- **Fast enough** to run in CI on every change.

## 2. Shape

```yaml
# docker-compose.integration.yml (sketch)
services:
  app:    { build: ., depends_on: [db, cache] }
  db:     { image: postgres:16, healthcheck: …, tmpfs/vol: ephemeral }
  cache:  { image: redis:7,  healthcheck: … }
  # optional integrations OFF by default; enable per suite
```

## 3. Lifecycle

```
1. up    → wait for all healthchecks (not just "started")
2. migrate → apply schema
3. seed  → deterministic test data (ID-banded, idempotent)
4. test  → run integration suite
5. down -v → always (teardown even on failure)
```

If a dependency is **not healthy**, fail fast — never run tests against a half-up stack
(a real source-project failure: a half-initialised LDAP volume stayed "unhealthy" and
poisoned runs).

## 4. Suites to include (Tier 3+)
- **Core-only**: all optional integrations OFF → must stay green.
- **All-on**: integrations enabled (with simulators/mocks for paid providers).
- **Failure injection**: a dependency down → app degrades, no 5xx.
- **Contract integration**: consumer ↔ provider against the real container.

## 5. CI integration
- Run in a pipeline stage after unit/contract.
- Cache image layers; keep total time bounded.
- Publish the teardown even on failure (no orphaned containers/volumes).

## 6. Anti-patterns
- `:latest` tags in test → non-reproducible flakiness.
- Shared long-lived volumes → cross-run contamination.
- "Wait and hope" instead of healthcheck-gated waits.
- Tests that pass only if a previous run left state behind.

## 7. Acceptance
- [ ] One command brings up a healthy, isolated integration env.
- [ ] Schema migrated + deterministic seed applied.
- [ ] Integration + core-only + failure-injection suites run against it.
- [ ] Teardown (`down -v`) runs even on failure.
- [ ] Reproducible in CI; pinned tags; bounded runtime.
