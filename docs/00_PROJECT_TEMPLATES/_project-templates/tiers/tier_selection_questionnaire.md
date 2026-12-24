# Tier Selection Questionnaire

> Answer each question, note points, sum them, then map the total to a tier.
> Be honest — inflating the tier wastes budget; deflating it causes rewrites.

## 1. Scorecard

| # | Question | 0 pts | 1 pt | 2 pts | 3 pts |
|---|---|---|---|---|---|
| Q1 | Number of distinct user roles | 1–2 | 3 | 4–5 | >5 or RBAC matrix |
| Q2 | Data model size (tables/entities) | ≤ 5 | 6–15 | 16–35 | >35 or sharded |
| Q3 | External integrations | 0–1 | 2 | 3–4 | >4 or mission-critical |
| Q4 | Runtime topology | single app | app + DB + worker | several services | orchestrated/distributed |
| Q5 | Availability requirement | best-effort | business hours | high (SLO p95) | 24/7 zero-downtime |
| Q6 | Environments | dev only | dev + prod | dev + staging + prod | + isolated integration envs |
| Q7 | Testing expectation | smoke | + unit | + integration/contract | + E2E + non-functional |
| Q8 | Security/compliance scope | baseline | auth + secrets | + audit/RBAC | + compliance regime |
| Q9 | Team size | 1 | 2–3 | 4–6 | >6 or multi-team |
| Q10 | Expected lifetime / change rate | throwaway | <1 yr | 1–3 yr | >3 yr, high churn |
| Q11 | AI/LLM as a feature | none | optional helper | core feature | multiple models/RAG/agents |
| Q12 | Cost sensitivity (FinOps) | low | moderate | high | strict ceilings/SLAs |

## 2. Mapping

| Total points | Tier |
|---|---|
| 0–8 | **Tier 1 — Simple / MVP** |
| 9–17 | **Tier 2 — Standard Full-Stack** |
| 18–26 | **Tier 3 — Complex / Multi-Service** |
| 27–36 | **Tier 4 — Enterprise / Distributed** |

## 3. Overrides (apply after scoring)

- If **Q5 = 3** (24/7 zero-downtime) → minimum **Tier 3**.
- If **Q4 = 3** (orchestrated/distributed) → minimum **Tier 4**.
- If **Q3 = 3** with mission-critical data → minimum **Tier 3**.
- If **Q11 = 3** (multi-model/RAG/agents) → apply the AI subsystem gates of Tier 3+ regardless of total.
- If **Q8 = 3** (compliance regime) → apply the security/audit gates of Tier 4 regardless of total.

## 4. Record the result

In the project `AGENTS.md`:

```
Project tier: Tier N — <name>   (score: NN / 36, dated YYYY-MM-DD)
Overrides applied: <none | list>
```

Any later change of tier is a PM decision + ADR (`tiers/README.md` rules).
