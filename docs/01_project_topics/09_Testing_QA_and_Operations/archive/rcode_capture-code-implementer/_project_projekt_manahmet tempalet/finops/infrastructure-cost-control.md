# Infrastructure & Operational Cost Control

> Keep runtime cloud/infra spend proportionate to the tier and the value. Most waste
> comes from over-provisioning, always-on idle services, and unmanaged data growth.

## 1. Resource sizing

- **Measure, then size.** Set container limits from observed usage, not guesses.
- Enforce explicit CPU/RAM limits on every service (no implicit "use the whole host").
- Define a **worst-case total** and check it fits the budget before deploying.
- Right-size the DB: connection pools, buffer sizes, and instance class from metrics.

## 2. Serverless vs container trade-off

| Workload shape | Prefer |
|---|---|
| Spiky / rare traffic, idle most of the time | serverless / scale-to-zero |
| Steady high throughput, latency-sensitive | containers / reserved |
| Stateful (DB, queue) | managed service, sized deliberately |
| Batch | scheduled jobs, not always-on workers |

Rule of thumb: when **idle time dominates**, pay-per-use wins; when **utilization is
high**, reserved containers win. Measure both per workload.

## 3. Data & query cost

- Index the queries you actually run; avoid full scans on big tables.
- **Egress** is often the hidden cost — minimize cross-region transfer and large payloads.
- Prune logs/metrics/history tables on a schedule; set retention explicitly.
- Compress and cache static assets; serve from CDN only if the egress math favors it.
- Avoid N+1 queries; batch reads.

## 4. Observability cost
- Sampling for traces; retention tiers for logs.
- Don't ship debug logs to a paid backend in prod; keep them local/rotated.
- Alert on SLOs, not on every metric (alert noise is a cost).

## 5. Budget guardrails
- Set **budget alerts** at 50 / 80 / 100 % of the monthly ceiling.
- Tag/namespace resources by project/environment so cost is attributable.
- A per-service cost ceiling; review the ledger (`cost-tracking-template.md`) weekly at T3+.

## 6. Anti-patterns (source-project lessons)
- Containers without limits → OOM/cost spikes.
- No fallback passwords in compose (`${VAR:-devpass}`) → also a security issue, not just ops.
- Log tables growing unbounded → storage + query cost.
- Mail/groupware merged into the app compose → blows the resource budget; keep separate stacks.

## 7. Quick checklist
- [ ] Every service has CPU/RAM limits + healthcheck.
- [ ] Worst-case total fits the budget.
- [ ] Retention set for logs/metrics/tables.
- [ ] Egress/query hotspots identified and optimized.
- [ ] Budget alerts configured (50/80/100 %).
- [ ] Resources tagged by project/environment.
