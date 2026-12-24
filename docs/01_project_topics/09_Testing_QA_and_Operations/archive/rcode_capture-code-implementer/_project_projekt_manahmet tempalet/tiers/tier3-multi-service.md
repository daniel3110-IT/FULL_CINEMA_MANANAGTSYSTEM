# Tier 3 — Complex / Multi-Service

> Modular services, background workers, caching, strict security and performance SLAs.
> Optimize for **bounded failure, observability, and verified integration**.

## 1. Scope criteria
- 4–5 roles or RBAC matrix, 16–35 entities, 3–4 integrations, several services + worker.
- High availability target (p95 SLOs); dev + staging + prod; integration + contract tests.
- Team of 4–6; expected life 1–3+ years; possible compliance scope.

## 2. Recommended topology
| Layer | Recommendation |
|---|---|
| Services | modular monolith or a few services, each with a clear boundary |
| Async | background workers + a queue (outbox pattern) |
| Cache | explicit cache layer with TTL + invalidation policy |
| Data | relational + read model where needed; strict migration discipline |
| Observability | structured logs, metrics, traces, SLO alerts |
| CI/CD | full gates + containerized integration environment |

## 3. Active artifacts
- Workflows: all five (full testing).
- Blueprints: all architecture + security + testing (`integration-environments`, `layout-regression`) + cicd.
- FinOps: all four (including `infrastructure-cost-control`).
- Roles: Software Engineer, UI/UX Designer, Coordinator, Software Architect, System Architect, System Engineer, DevOps Engineer, AI Engineer (opt), PM, Audit Specialist, Documentation, Research.
- Skills: all six.

## 4. Phase 0 checklist
- [ ] Tier recorded; `AGENTS.md` filled.
- [ ] Service boundaries + contracts documented (ADR per boundary).
- [ ] Containerized integration environment exists (`integration-environments.md`).
- [ ] Background jobs use an outbox/queue with retry + idempotency.
- [ ] SLOs defined; alerts wired for user-facing paths.
- [ ] Caching has a TTL + explicit invalidation strategy.
- [ ] Full CI gates + containerized integration test on every change.
- [ ] **Core-only gate**: app works with all integrations OFF.

## 5. Typical risks & mitigations
| Risk | Mitigation |
|---|---|
| Cascading failure across services | timeouts, retries+backoff, circuit-breakers, graceful degradation |
| Distributed jobs corrupt data | outbox + idempotency keys + transactions |
| "Works locally, fails integrated" | containerized integration env in CI |
| Cache staleness bugs | explicit invalidation + TTL + tests |
| Blind incidents | SLOs + traces + structured logs |
| Cost creep from always-on services | `infrastructure-cost-control.md` + limits |

## 6. Definition of Done (Tier 3)
- [ ] Vertical-slice loop green, including containerized integration + layout regression.
- [ ] SLOs unaffected or improved (measured).
- [ ] Failure paths tested (integration down → graceful degradation, no 5xx).
- [ ] Observability added for new paths (logs/metrics/traces/alerts).
- [ ] Cost impact recorded in the ledger.
- [ ] Runbook updated for the new failure modes.
