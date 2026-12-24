# 05 — Vertical-Slice Protocol (Anti-Regression Gate)

> **The master loop.** Every module, feature or extension completes the *entire*
> slice below before the next task starts. This is what prevents the classic
> cascading failure where new code breaks previously working features.
> Enforced by `AGENTS.md` §2. This file is the authoritative procedure.

## 1. The loop

```
            ┌───────────────────────────────────────────────────────────┐
            │  1 ANALYZE → 2 SPECIFY → 3 PLAN → 4 IMPLEMENT               │
            │            → 5 UNIT-TEST → 6 INTEGRATION-TEST              │
            │            → 7 LAYOUT/UI-VERIFY → 8 REGRESSION-CHECK        │
            └───────────────────────────────────────────────────────────┘
                                   │ any step red
                                   ▼
                         STOP · fix · re-run step (max 2 tries, then escalate)
```

**Rule:** you may not begin a new slice while any step of the current slice is red.

## 2. The eight gates (exit criteria — all binary)

| # | Step | Exit criterion (objectively true) | Reference |
|---|---|---|---|
| 1 | **Analyze** | Affected files, dependencies, blast radius listed | `02` §1 |
| 2 | **Specify** | Acceptance criteria written, each verifiable | `01` |
| 3 | **Plan** | Ordered steps + a named acceptance command per step | `02` §3 |
| 4 | **Implement** | Smallest diff satisfying the spec; scope-limited | `AGENTS.md` §4 |
| 5 | **Unit-test** | New/changed logic has a passing unit test | `03` §2 |
| 6 | **Integration-test** | Works with the rest of the system (containerized at T3+) | `03` §4 |
| 7 | **Layout/UI-verify** | Where a UI exists: rendered + verified, evidence attached | `03` §5 |
| 8 | **Regression-check** | Full existing suite: **zero new failures** | `03` §6 |

## 3. Why this order (the anti-regression logic)

- **Analyze before implement** → you edit the right files and see the blast radius up front.
- **Specify before code** → "done" is objective, not a feeling.
- **Unit before integration** → cheap failures surface before expensive ones.
- **Layout-verify before regression** → visual breakage is caught in the slice, not by users.
- **Regression-check last, always** → the whole system is re-proven green *after* your change.

Skipping any gate is the exact failure mode this template exists to prevent
(observed repeatedly in the source project: seed-generator syntax, LDAP attributes,
routing drift, panel TypeError — each was a slice that "finished" without a full re-run).

## 4. Slice sizing

- A slice is **one feature/behaviour**, not one layer. "Add CSV export" is a slice;
  "build the reporting module" is an epic of several slices.
- If a slice cannot pass gate 8 within a reasonable budget, it is too big — split it.
- Each slice ends in a **commit** that is green at every gate.

## 5. Failure handling

- Step red → fix inside the slice; re-run **that** step.
- Two consecutive failures on the same step → **stop**, report the failing line +
  evidence (≤2 lines), and escalate. Do not loop endlessly.
- A red gate discovered in the **next** slice means the *previous* slice was not
  truly done — return, close it properly, then resume.

## 6. Tier scaling of the loop

| Gate | T1 | T2 | T3 | T4 |
|---|---|---|---|---|
| Analyze | minimal | ✅ | ✅ | ✅ |
| Specify | ✅ | ✅ | ✅ | ✅ |
| Plan | ✅ | ✅ | ✅ | ✅ |
| Unit-test | smoke+1 | ✅ | ✅ | ✅ |
| Integration-test | – | contract | ✅ containerized | ✅ + staging parity |
| Layout-verify | if UI | ✅ | ✅ | ✅ |
| Regression-check | ✅ | ✅ | ✅ | ✅ |

Even Tier 1 runs gates 1, 2, 4, 5(basic), 8 — the loop is never fully skipped.

## 7. Slice report (≤5 lines, appended to the task)

```
SLICE: <feature>   TIER: T<N>
GATES: 1✅ 2✅ 3✅ 4✅ 5✅ 6✅/n.a. 7✅/n.a. 8✅
CHANGED: <files>
VERIFY: <acceptance command + result>
REGRESSIONS: none | <list with cause>
```

A slice is **DONE** only when all applicable gates show ✅ and regressions = none.
