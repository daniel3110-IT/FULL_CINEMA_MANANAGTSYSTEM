<!-- tier: opt,T2,T3,T4 | trigger: audit / pre-release review | outputs: findings register | acceptance: every finding has evidence+owner+severity -->

# SKILL — Report Audit

Produce a prioritized, evidence-backed findings register. **No assumed findings.**

## When
Pre-release review · security/dependency concern · periodic quality audit ·
regression investigation.

## Inputs
Scope (paths/areas), the threat/quality model, known baseline.

## Steps
1. **Define scope** and the model (what "bad" means: security, correctness, perf, docs).
2. **Scan automated gates first**: lint, secret-scan, dependency audit, static analysis.
3. **Inspect by area**: code, architecture, security, dependencies, docs — in that order.
4. **For each finding**, capture: ID, title, area, **evidence (file:line or repro)**,
   **severity (impact × likelihood, justified)**, proposed fix, owner.
5. **Run/test a repro** to confirm it is real (no theoretical findings without proof).
6. **Prioritize**: S1 (blocker) → S4 (nit); group by fix effort.
7. **Track to closure**; verify each fix with the gate that would catch it.

## Severity guide
| Sev | Meaning | Action |
|---|---|---|
| S1 | data loss / security / outage | block release, fix now |
| S2 | broken feature / regression | fix before release |
| S3 | degraded / tech debt | schedule |
| S4 | nit / style / doc | backlog |

## Output template (findings register)
```
| ID | Area | Sev | Title | Evidence (file:line/repro) | Fix | Owner | Status |
| F-01 | security | S2 | token in query string | api/index.php:42 | use header | @eng | open |
```

## Acceptance
- [ ] Every finding has evidence + severity (justified) + owner + status.
- [ ] No assumption-based findings (all verified).
- [ ] Automated gates (lint/secret-scan) run and reported.
- [ ] Register exported as a table; S1/S2 have owners.
- [ ] Closure verified by the catching gate.

## Anti-patterns
Vague "looks risky" findings · no severity · no owner · never closing the loop.
