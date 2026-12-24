# finops/ — Cost Optimization (LLM/API + Infrastructure)

> Cost is a **first-class non-functional requirement**. AI-assisted development can
> burn tokens and cloud spend fast; this folder makes cost visible and controlled.

| File | Scope |
|---|---|
| `llm-token-optimization.md` | tactics to cut token/API spend without losing quality |
| `model-routing-table.md` | which model tier for which task (the routing matrix) |
| `infrastructure-cost-control.md` | resource sizing, serverless vs container, DB/egress, budgets |
| `cost-tracking-template.md` | the ledger + budget-alert thresholds you fill per project |
| `reference/model-cost-analysis.md` | raw OpenRouter cost/performance data (Dec 2026) |
| `reference/model-routing-recommendations.md` | raw role→model recommendations (Dec 2026) |

## The three cost levers

1. **Model routing** — cheap/fast models do the bulk; reasoning models for hard
   cases; frontier models rarely. The single biggest token-cost lever.
2. **Context discipline** — retrieval + prompt caching + not-reading-whole-files.
   Cuts input tokens (the dominant cost) by 50–95 %.
3. **Infrastructure sizing** — right-size containers, prune logs, control egress,
   prefer managed/serverless where idle time dominates.

## Golden ratio (from the source project's measured usage)

| Share | Task class | Model tier |
|---|---|---|
| ~85 % | workers (daily coding, CSS, scripts, configs) | cheap/fast |
| ~12 % | planning & audits | medium/reasoning |
| ~3 % | hard edge cases (rare) | frontier |

Fill `cost-tracking-template.md` at project start; review it weekly at Tier 3+.

## Proven economics (source project)
- Local runtime (self-hosted model) → **€0 marginal API cost** (power only).
- Same work via a budget cloud model ≈ €27–41; via a premium model ≈ hundreds. The
  leverage vs. a classic human team is **orders of magnitude** — see the reference files.
