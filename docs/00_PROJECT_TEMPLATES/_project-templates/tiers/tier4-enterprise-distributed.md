# Tier 4 — High-Complexity / Enterprise

> Distributed systems, microservices (or an explicit monolith-hybrid), containers and
> orchestration, isolated integration test environments, full observability, and
> zero-downtime deployments. Optimize for **safety at scale and reversibility**.

## 1. Scope criteria
- >5 roles, >35 entities (or sharded), >4 or mission-critical integrations.
- Orchestrated/distributed runtime; 24/7 zero-downtime; DR required.
- dev + staging + prod + isolated integration envs; E2E + non-functional tests.
- Team >6 / multi-team; life >3 years; often a compliance regime.

## 2. Recommended topology
| Layer | Recommendation |
|---|---|
| Services | microservices **or** a deliberate monolith-hybrid (record the choice as an ADR) |
| Orchestration | containers + orchestration (Compose/K8s/Nomad) with IaC |
| Data | per-service data ownership; no shared-write database across services |
| Messaging | durable queue/bus with idempotency + dead-letter |
| Environments | isolated integration/test envs; **staging parity** with prod |
| Deployment | zero-downtime (blue/green or canary) + automated rollback |
| Observability | logs + metrics + traces + SLOs + error budgets + dashboards |
| Governance | audit register, ADRs, change management, DR runbooks |

## 3. Active artifacts
- Workflows: all five (full).
- Blueprints: **all** (architecture, security, testing incl. integration envs, cicd, stacks).
- FinOps: all four (full ledger + egress/DB optimization).
- Roles: **all 21** (this is where the full roster is justified).
- Skills: all six.

## 4. Phase 0 checklist
- [ ] Tier recorded; `AGENTS.md` filled; monolith-vs-microservice decision as ADR.
- [ ] IaC for every environment; `validate`/`plan` in CI.
- [ ] Per-service data ownership documented (no shared-write DB).
- [ ] Isolated integration envs exist; staging is prod-parity.
- [ ] Zero-downtime deploy + **automated rollback** implemented and tested.
- [ ] SLOs + error budgets + alerting live.
- [ ] DR plan with **tested** restore (RTO/RPO documented).
- [ ] Compliance/audit process + findings register active.
- [ ] Resource limits + budget alert per service.

## 5. Typical risks & mitigations
| Risk | Mitigation |
|---|---|
| Distributed transactions corrupt state | sagas/outbox + idempotency + compensation |
| Deploy causes outage | zero-downtime + canary + auto-rollback |
| Environment drift | full IaC + staging parity + config validation |
| Cost explosion | resource limits + FinOps ledger + budget alerts |
| Cross-service coupling | contract-first + explicit ownership + versioning |
| Failed DR discovered too late | scheduled, tested restore drills |

## 6. Definition of Done (Tier 4)
- [ ] Vertical-slice loop green incl. E2E, non-functional, and layout where relevant.
- [ ] Deploy is zero-downtime and rollback tested.
- [ ] Contracts versioned; consumers verified.
- [ ] SLOs/error budgets unchanged or improved; alerts healthy.
- [ ] DR + backup verified this cycle.
- [ ] Cost recorded and within budget; audit findings closed or tracked.
- [ ] ADRs updated for any structural/ownership change.
