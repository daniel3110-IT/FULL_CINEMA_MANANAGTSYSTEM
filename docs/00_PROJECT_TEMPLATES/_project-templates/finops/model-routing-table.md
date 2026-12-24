# Model Routing Table

> Which model tier for which task. This is the curated, stable policy; the raw
> provider data and role-by-role recommendations are in `reference/`.

## 1. Task → tier policy

| Task class | Tier | Why |
|---|---|---|
| Bulk coding, CSS, scripts, configs, regex, log parsing | **Cheap / fast** | high volume, low reasoning need |
| Sub-agent loops, TDD cycles, lint fixes, boilerplate | **Cheap / fast** | many iterations, small deltas |
| Fast code review / smoke check | **Cheap / fast** | breadth over depth |
| Architecture planning, refactors, schema design | **Medium / reasoning** | needs planning, not speed |
| Security / audit deep pass | **Medium / reasoning** | correctness matters |
| Design-system / layout audit | **Medium** (vision) | multimodal where UI is involved |
| Frontier edge cases (rare), critical migrations, hard bugs | **Frontier** | only on evidence, ~3 % |

## 2. Provider-agnostic tier mapping

Use this table with *your* provider's catalog; fill the actual model names once
(dated) and keep them current.

| Tier | Your model (fill) | Input $/M | Output $/M | Dated |
|---|---|---|---|---|
| Cheap / fast (worker) | `«model»` | `«…»` | `«…»` | YYYY-MM-DD |
| Cheap / fast (worker #2) | `«model»` | `«…»` | `«…»` | |
| Medium / reasoning | `«model»` | `«…»` | `«…»` | |
| Vision (UI audit) | `«model»` | `«…»` | `«…»` | |
| Frontier (rare) | `«model»` | `«…»` | `«…»` | |
| Local / self-hosted | `«model»` | €0 marginal | €0 marginal | |

## 3. Distribution

Aim for roughly **85 % cheap / 12 % medium / 3 % frontier**. If frontier share
climbs, investigate: usually the spec or context is unclear, not the model too weak.

## 4. Reference evidence (decided Dec 2026, provider = OpenRouter)

From `reference/model-routing-recommendations.md` — e.g. a cheap multimodal worker
(≈ $0.03/$0.18 per M) for design/CSS, a cheap fast coder (≈ $0.02/$0.45 per M) for
daily code, a reasoning model for refactors/security, and a frontier model reserved
for rare hard cases. **Prices change** — re-verify and re-date before relying on them.

## 5. Rules
- One model per tier by default; add a second worker only if it measurably helps.
- Every routing decision cites the tier, not the brand.
- Re-baseline this table at project start and on any billing surprise.
- A feature whose cost ceiling is hit is routed cheaper before it is re-funded.
