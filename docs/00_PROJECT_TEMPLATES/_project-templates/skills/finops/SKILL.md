<!-- tier: opt,T2,T3,T4 | trigger: cost concern / new AI feature | outputs: routing + budget + ledger | acceptance: ceiling set; ledger updated; routing documented -->

# SKILL — FinOps

Keep AI and infrastructure cost proportionate and visible.

## When
A new AI feature is proposed · a cost concern/anomaly appears · periodic budget review.

## Inputs
The task/feature, expected volume, current `cost-tracking-template.md` ledger.

## Steps
1. **Classify the work** (bulk / planning / frontier) → pick a model tier
   (`finops/model-routing-table.md`).
2. **Estimate cost**: calls × avg input/output × price (use the dated tier table).
3. **Apply reduction tactics** (`finops/llm-token-optimization.md`): caching, retrieval,
   batching, output control.
4. **Set a ceiling** per feature and per period; define the action when hit.
5. **Infra check** (if relevant): right-size, limits, retention, egress
   (`finops/infrastructure-cost-control.md`).
6. **Update the ledger** (`cost-tracking-template.md`) with the estimate + tier + ceiling.
7. **Record** the routing decision so future agents reuse it.

## Quick cost sanity
- Cheap model does ~85 % of work; escalating to frontier for bulk is a red flag.
- If a feature needs frontier for >~3 % of calls, revisit the spec/context first.
- Local/self-hosted = €0 marginal — prefer it where latency allows.

## Acceptance
- [ ] Work classified → model tier chosen.
- [ ] Cost estimated (dated prices).
- [ ] Reduction tactics applied where possible.
- [ ] Per-feature ceiling + action defined.
- [ ] Ledger updated; routing documented.

## Anti-patterns
Premium model for everything · no ceiling · unbounded context · ledger not maintained.
