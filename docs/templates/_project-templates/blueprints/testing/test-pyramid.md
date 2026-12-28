<!-- tier: opt,T2,T3,T4 | deps: - | load-when: writing tests | acceptance: unit+contract green (integration at T3+) -->

# Blueprint — Test Pyramid

> **Problem it solves:** only manual smoke tests; regressions discovered by users.
> **Rule:** many fast unit tests, fewer contract tests, fewer integration/E2E tests —
> and the full suite re-run after every change (the regression gate).

## 1. The pyramid

```
        ▲  few   E2E / non-functional      (Tier 3+)
       ███        Integration / container  (Tier 3+)
      █████       Contract                 (any boundary)
     ███████      Unit                     (always, T2+)
    █████████     (fast, deterministic, most numerous)
```

## 2. Unit tests
- One behaviour per test; the test name states the expectation.
- Cover: happy path, edge cases, failure paths, and the spec's acceptance criteria.
- Pure: no network, no DB, no clock/random non-determinism.
- **Bug-fix rule:** add a test that fails before the fix and passes after.

## 3. Contract tests
- For every boundary in `contract-first-design.md`.
- Assert status + required fields + types + error envelope.
- Run in CI; a schema change without a test update fails the build.

## 4. Integration tests
- Real dependencies (DB, queue, cache) via the containerized env
  (`integration-environments.md`).
- Cover cross-module behaviour and failure paths (dependency down → degrade).
- **Core-only integration test**: all optional integrations OFF → still green.

## 5. E2E & non-functional (Tier 3+)
- E2E: a few critical user journeys only (login → do the main thing → see result).
- Non-functional: p95 latency, accessibility, security headers per NFR.

## 6. The regression gate
After every change:
```
run unit + contract + integration (per tier) + E2E (per tier)  →  zero NEW failures
```
Not "the new tests pass" — the **whole suite** must still pass.

## 7. Coverage guidance
- Target ≥ 70 % on domain/core logic (not a vanity metric on glue code).
- 100 % on critical paths (auth, payments, permissions).
- Coverage is a floor, not a goal; missing failure-path tests count as low coverage.

## 8. Acceptance
- [ ] Unit tests for domain logic, fast and deterministic.
- [ ] Contract tests per boundary; in CI.
- [ ] Integration suite green (T3+) incl. core-only gate.
- [ ] Full suite: zero new failures after the change.
- [ ] Bug fixes ship with a failing-then-passing regression test.
