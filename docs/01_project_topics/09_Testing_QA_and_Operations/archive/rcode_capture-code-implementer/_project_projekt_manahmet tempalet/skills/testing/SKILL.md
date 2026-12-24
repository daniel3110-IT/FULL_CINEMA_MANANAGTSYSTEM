<!-- tier: opt,T2,T3,T4 | trigger: need tests for a change | outputs: unit/contract/integration tests | acceptance: full suite green; new logic covered -->

# SKILL — Testing

Add the right tests at the right level for a change, then prove the whole suite is green.

## When
A new/changed behaviour needs proof; a boundary changed; a bug fix needs a guard.

## Inputs
The change, its spec/acceptance criteria, existing test setup.

## Steps
1. **Map ACs → test levels** (per `blueprints/testing/test-pyramid.md`):
   - pure logic → unit
   - boundary/API → contract
   - cross-module/DB/queue → integration
   - critical journey → E2E
2. **Write unit tests** for domain logic: happy path + edges + failure paths.
3. **Write contract tests** for each changed boundary (status/fields/types/error shape).
4. **Write integration tests** where modules interact (T3+; core-only + all-on).
5. **Bug fix**: first write a test that **fails** (reproduces), then fix until it passes.
6. **Run the full existing suite** — not just the new tests.
7. **Record** the commands + results in the task.

## Test quality rules
- One behaviour per test; name states expectation.
- Deterministic: no network/clock/random in unit tests.
- Assert behaviour, not implementation details.
- Fast: keep the suite CI-friendly.

## Acceptance
- [ ] New/changed logic has tests at the correct level.
- [ ] Every changed boundary has a contract test.
- [ ] Bug fixes have a fail-before/pass-after test.
- [ ] Full suite: zero new failures.
- [ ] Commands + results recorded.

## Anti-patterns
Only testing the happy path · testing implementation not behaviour ·
"new tests pass" while the whole suite is red.
