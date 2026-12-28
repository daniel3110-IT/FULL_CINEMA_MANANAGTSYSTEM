# 03 — Testing, Integration & Layout Verification

> Prove the slice works — at every level — before declaring it done. Output artefact:
> green test results (unit, contract, integration, layout). A red gate blocks the next slice.

## 1. Test levels (test pyramid)

| Level | What it proves | When |
|---|---|---|
| **Unit** | one function/module behaves per spec, in isolation | always (T2+) |
| **Contract** | the interface matches the agreed contract | whenever a boundary exists |
| **Integration** | modules/services work together (DB, queue, cache, container) | T3+ (containerized) |
| **E2E** | a user journey works end-to-end | T3+ core journeys |
| **Non-functional** | performance/a11y/security targets met | T3+ per NFR |
| **Layout/UI regression** | rendered UI matches intent, no visual break | whenever a UI exists |

Test strategy detail: `blueprints/testing/test-pyramid.md`.

## 2. Unit tests
- One behaviour per test; name states the expectation.
- Cover the spec's acceptance criteria, the edge cases, and the failure paths.
- Fast, deterministic, no network/DB in pure unit tests.
- A bug fix adds a test that **fails before**, **passes after**.

## 3. API contract tests
- Validate success **and** error shapes (status + body).
- Validate required fields, types, and status codes.
- Run in CI; a contract change without a test update is a defect.

## 4. Containerized integration tests (Tier 3+)
- Spin up real dependencies (DB, broker, cache) via compose/orchestration.
- Run the integration suite against them (`blueprints/testing/integration-environments.md`).
- **Core-only gate**: run with all optional integrations OFF → must stay green (no 5xx).
- Clean, isolated, reproducible each run.

## 5. Layout / UI verification
- Render the page/component and **check it structurally and visually** (see `blueprints/testing/layout-regression.md`).
- Verify: no overflow, no overlapping elements, correct breakpoints, keyboard focus, contrast.
- Compare against the intended layout; capture evidence (screenshot/structure diff).
- A UI change is **not done** until this passes.

## 6. Regression gate (mandatory)
Run the **full existing suite**, not just the new tests. The change is acceptable only
if **zero new failures** appear. This is the heart of the anti-regression protocol.

## 7. Exit criteria
- [ ] Unit tests for new/changed logic pass.
- [ ] Contract tests pass for every changed boundary.
- [ ] Integration/E2E pass (per tier).
- [ ] Layout verified where a UI exists (evidence attached).
- [ ] Full existing suite: **zero new failures**.
- [ ] Results recorded (command + outcome) in the task report.
