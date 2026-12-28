# Cost Tracking Template

> Copy this into your project (e.g. `docs/reference/finops/ledger.md`) and fill it in at project
> start. Review weekly at Tier 3+, monthly at Tier 1–2.

## 1. Budget header

```
Project: <name>            Tier: T<N>
Monthly AI/token ceiling:  <amount> <currency>
Monthly infra ceiling:     <amount> <currency>
Alert thresholds:          50% / 80% / 100%   owner: <role/person>
Start date:                YYYY-MM-DD
```

## 2. Model policy snapshot (from `model-routing-table.md`)

| Tier | Model | In $/M | Out $/M | Dated |
|---|---|---|---|---|
| Cheap/fast | `«…»` | `«…»` | `«…»` | |
| Medium | `«…»` | `«…»` | `«…»` | |
| Frontier | `«…»` | `«…»` | `«…»` | |
| Local | `«…»` | €0 marginal | €0 marginal | |

## 3. Usage ledger (append one row per billing period)

| Period | Phase/work | Input M | Output M | Model tier | Cost | Notes |
|---|---|---:|---:|---|---:|---|
| YYYY-MM | discovery | `«…»` | `«…»` | cheap | `«…»` | |
| YYYY-MM | build | `«…»` | `«…»` | mixed | `«…»` | |
| YYYY-MM | audit | `«…»` | `«…»` | medium | `«…»` | |

## 4. Infrastructure ledger

| Service | Limits (CPU/RAM) | Est. monthly | Actual | Notes |
|---|---|---|---|---|
| app | `«…»` | `«…»` | `«…»` | |
| db | `«…»` | `«…»` | `«…»` | |
| cache/queue | `«…»` | `«…»` | `«…»` | |

## 5. Variance review
- Actual vs ceiling: `«…»` %.
- Biggest cost driver this period: `«…»`.
- Action if over budget: route cheaper / raise caching / right-size / pause feature.

## 6. Optimisation backlog
- [ ] `«tactic»` — expected saving `«…»` — owner — status.
