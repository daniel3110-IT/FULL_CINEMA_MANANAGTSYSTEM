# tiers/ — Project Complexity Tiers

Match the blueprint to the project. Over-engineering wastes budget and slows the
team; under-engineering creates rewrites. These four tiers let the AI (and humans)
activate exactly the right amount of process.

| Tier | Name | One-line definition |
|---|---|---|
| 1 | Simple / Lightweight (MVP) | one app, one database, a handful of screens, single deploy |
| 2 | Medium / Standard Full-Stack | structured API, auth, migrations, CI/CD, multiple features |
| 3 | Complex / Multi-Service | modular services, background workers, caching, security/performance SLAs |
| 4 | High-Complexity / Enterprise | distributed systems, containers/orchestration, monolith-hybrid, isolated integration envs, observability, zero-downtime |

## How to choose

1. Read `tier_selection_questionnaire.md`; answer the questions; sum the score.
2. Confirm the resulting tier against `scaling_matrix.md`.
3. Open that tier's file and run its **Phase 0 checklist**.
4. Load only the artifacts the matrix marks active for that tier.

## Files

| File | Purpose |
|---|---|
| `tier_selection_questionnaire.md` | scored rubric → tier |
| `scaling_matrix.md` | authoritative artifact activation per tier + "escalate to next tier when…" |
| `tier1-simple-mvp.md` | lean blueprint + checklist |
| `tier2-standard-fullstack.md` | structured full-stack blueprint + checklist |
| `tier3-multi-service.md` | multi-service blueprint + checklist |
| `tier4-enterprise-distributed.md` | distributed/enterprise blueprint + checklist |

## Rules

- **A project has one declared tier.** Record it in the project `AGENTS.md`.
- **Tier can rise, never silently fall.** Dropping the tier requires a PM decision + ADR.
- When a single feature clearly exceeds the project's tier (e.g. a distributed job in a Tier 1 app), apply the **higher tier's gates for that feature only** and record it.
- The matrix is the tie-breaker on doubt: when unsure between two tiers, take the higher one.
