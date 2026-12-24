# workflows/ — Lifecycle Playbooks (SOPs)

End-to-end standard operating procedures. Each is a sequence with **objective exit
criteria** — you advance only when the criteria are met.

| File | Covers | Use when |
|---|---|---|
| `01-discovery-specification.md` | vague idea → unambiguous spec | before any code |
| `02-architecture-incremental.md` | isolation, dependency mapping, contract-first, incremental build | designing a feature/system |
| `03-testing-verification.md` | unit, API contract, containerized integration, UI/layout regression | proving it works |
| `04-debugging-postmortem.md` | root-cause triage without side effects + retrospective | something broke |
| `05-vertical-slice-protocol.md` | the master loop that binds 01–04 for **every** feature | always |

## The master loop (summary)

```
DISCOVER → SPECIFY → (ARCHITECT) → IMPLEMENT → UNIT-TEST → INTEGRATION-TEST → LAYOUT-VERIFY → REGRESSION-CHECK → RETROSPECT
```

`05-vertical-slice-protocol.md` is the authoritative re-statement of this loop and
the **anti-regression gate**. Workflows `01`–`04` are the detailed procedures each
phase references.

## Rules

- **One slice at a time.** Do not open the next slice while the current one has a red gate.
- **Every workflow ends in an artefact**: a spec, a plan, a test, a finding, a retrospective.
- **Exit criteria are binary** — pass or not pass; "mostly works" is a fail.
- These workflows are **tier-scaled** via `tiers/scaling_matrix.md` (e.g. Tier 1 may
  shorten `02`, but never skips `05`).
