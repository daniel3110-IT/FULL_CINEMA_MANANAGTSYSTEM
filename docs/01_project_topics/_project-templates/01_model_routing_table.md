# Model Routing Table — Rev. 63 Wave (adaptiert aus `finops/model-routing-table.md`)

> **Basis:** `00_AI_PROJECT_TEMPLATES` v1.8.0 · `finops/model-routing-table.md` ·
> `roles/_routing_matrix.md` §4 · project README *AI-assisted development* (Rev. 52).
> **Dated:** 2026-12-20. Prices change — re-verify before reliance.

## 1. Tier mapping (project-specific, OpenRouter)

| Tier | Model (OpenRouter ID) | Input $/1M | Output $/1M | Role |
|---|---|---|---|---|
| Cheap / fast (worker) | `deepseek/deepseek-v4.1-flash-1214` | 0.036 | 0.38 | ACT MODE: code, seeds, docs |
| Cheap / fast (aux) | `deepseek/deepseek-v4.1-flash` · `qwen/qwen3.6-flash` | — | — | fallback / fast diffs |
| Medium / reasoning | `qwen/qwen3.6-plus` | 0.325 | 1.95 | PLAN MODE: specs, ERD, contracts, review |
| Frontier (rare) | `qwen/qwen4-max` | 1.425 | 4.275 | **FORBIDDEN in this wave** (no escalation requested) |

## 2. Task-to-model routing table (S6–S13)

| Task class | Tier | Model | Rule |
|---|---|---|---|
| Discovery analysis, ERD/state modeling, API contract design (PLAN) | Medium ≤ 12 % | `qwen/qwen3.6-plus` | done — this plan |
| SQL migration block (guarded DDL + seeds) | Cheap ≤ 85 % | `deepseek/deepseek-v4.1-flash-1214` | via `06_rev63_schema_and_seeds.md` |
| PHP helper library (`member_center.php`) | Cheap ≤ 85 % | `deepseek/deepseek-v4.1-flash-1214` | contract-first functions only |
| Seed scripts (150+ members, 22 movies, archive/collections) | Cheap ≤ 85 % | `deepseek/deepseek-v4.1-flash-1214` | deterministic, idempotent |
| Backend API endpoints (api/v2 member routes — next ACT slice) | Cheap ≤ 85 % | `deepseek/deepseek-v4.1-flash-1214` | reuse `member_center.php` |
| Frontend UI (member area, archive, collections — next ACT slice) | Cheap ≤ 85 % | `deepseek/deepseek-v4.1-flash-1214` | `ch-*` design system, no new libs |
| Markdown updates (`_New_Topics`, `Open_New_Topics`, roadmap, credentials) | Cheap ≤ 85 % | `deepseek/deepseek-v4.1-flash-1214` | truth-sync only |
| Verification review, regression triage (if a gate fails) | Medium ≤ 12 % | `qwen/qwen3.6-plus` | evidence-based |
| Frontier escalation (≤ 3 %) | — | — | **not requested — stop + ask human first** |

## 3. Distribution & rules

- Target **85 % cheap / 12 % medium / 3 % frontier**; this wave plans **0 % frontier**.
- One model per tier by default; routing decisions cite the **tier**, not the brand.
- **No silent escalation** — a higher tier needs the Human-in-the-Loop gate
  (`AGENTS.md` §2c: options + cost + recommendation, then wait).
- If a feature cost ceiling is hit: route cheaper first, do not re-fund.
- Cost estimates are dated estimates, never guarantees (see `03_finops_ledger.md`).

## 4. Forbidden in this wave

- Any frontier-model call without a written human Yes.
- Any Git command by the AI agent.
- Any change to production scope; all seed/demo data stays in Dev/Test
  (`AGENTS.md` §2e).
