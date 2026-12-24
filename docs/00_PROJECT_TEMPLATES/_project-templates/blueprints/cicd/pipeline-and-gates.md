<!-- tier: opt,T2,T3,T4 | deps: - | load-when: CI/CD setup | acceptance: all blocking gates run on push -->

# Blueprint — CI/CD Pipeline & Gates

> **Problem it solves:** no CI; gates existed only as prose and were run manually (or
> not at all). **Rule:** every gate is automated and blocking. A failing gate stops the
> merge/deploy.

## 1. Pipeline stages (ordered)

```
lint → unit → contract → secret-scan → build → integration (T3+) → layout (if UI) → deploy (gated)
```

| Stage | Blocks merge? | Blocks deploy? |
|---|---|---|
| Lint / format / static analysis | ✅ | ✅ |
| Unit tests | ✅ | ✅ |
| Contract tests | ✅ | ✅ |
| Secret scan (full history) | ✅ | ✅ |
| Build (image/artifact) | ✅ | ✅ |
| Integration tests (T3+) | ✅ | ✅ |
| Layout/visual (if UI) | ✅ | ✅ |
| Smoke on deployed env | – | ✅ |
| Rollback check | – | ✅ (T3+) |

## 2. Gate rules
- **Fail fast**: cheapest gate first (lint before integration).
- **Blocking**: a red gate stops the pipeline; no "continue on error".
- **Deterministic**: pinned tool/image versions; no `:latest` in the pipeline.
- **Cached but correct**: cache dependencies/layers; never cache stale test artifacts.

## 3. Secrets in CI
- Injected from the CI secret store at runtime; never in the repo or logs.
- Masked in output; rotated on exposure.
- Per-environment secrets (staging ≠ prod).

## 4. Release strategy (by tier)
| Tier | Strategy |
|---|---|
| T1 | direct deploy, smoke after |
| T2 | build → deploy staging → smoke → promote prod |
| T3 | + canary/blue-green, automated rollback |
| T4 | + zero-downtime, tested rollback, DR check |

## 5. Rollback
Every deploy has a one-step reversal:
- image tag rollback, or
- migration down + previous artifact.
Document and **test** the rollback path (a rollback you never ran is a guess).

## 6. Branch protection
- `main` requires: green CI + review.
- No direct pushes to `main`.
- Conventional commits enforced (`commit-conventions.md`).

## 7. Acceptance
- [ ] All stages defined and automated; gates blocking.
- [ ] Secret-scan on full history; secrets from CI store.
- [ ] Deterministic (pinned versions); cache correct.
- [ ] Release strategy matches tier; rollback tested.
- [ ] Branch protection on `main`.
