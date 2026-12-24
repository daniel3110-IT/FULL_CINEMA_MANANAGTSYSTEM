# _project-templates/ — Rev. 63 Governance Templates (Member Area & Catalog Wave)

> **Wave:** Rev. 63 — Member Area Expansion (4 features + master data), 150+ member
> seed, 20+ movie catalog, movie archive / classics / curated collections.
> **Created:** 2026-12-20 · **Cycle:** PLAN `qwen/qwen3.6-plus` → ACT `deepseek/deepseek-v4.1-flash-1214`.
> **Source templates:** `00_AI_PROJECT_TEMPLATES` v1.8.0 (`AGENTS.md`,
> `finops/model-routing-table.md`, `roles/_routing_matrix.md`,
> `workflows/05-vertical-slice-protocol.md`, `TEMPLATE_INDEX.md`) — adapted, not copied 1:1.

## File index

| File | Purpose |
|---|---|
| [`01_model_routing_table.md`](01_model_routing_table.md) | Task-to-model routing table for this wave (85/12/3 FinOps envelope, no auto-escalation) |
| [`02_vertical_slice_checklist.md`](02_vertical_slice_checklist.md) | Vertical-slice gate checklist S6–S13 (DB → API → UI → Seed → Verify) |
| [`03_finops_ledger.md`](03_finops_ledger.md) | FinOps ledger template + this wave's entries (estimates, dated basis) |
| [`04_role_bindings.md`](04_role_bindings.md) | Persona/role bindings for the wave (Discovery Domain Analyst → FinOps Controller) |
| [`05_act_mode_prompt_deepseek.md`](05_act_mode_prompt_deepseek.md) | Ready-to-paste ACT-MODE prompt for `deepseek/deepseek-v4.1-flash-1214` |
| [`06_rev63_schema_and_seeds.md`](06_rev63_schema_and_seeds.md) | Full DDL reference, seed ID ranges, member/movie/collection tables, verification SQL |

## Binding rules (inherited from `00_AI_PROJECT_TEMPLATES` v1.8.0)

1. **Plan before Act** (`AGENTS.md` §1) — specs in [`_New_Topics.md`](../_New_Topics.md);
   tasks in [`Open_New_Topics.md`](../Open_New_Topics.md).
2. **Anti-regression vertical slice** (`AGENTS.md` §2, `workflows/05-vertical-slice-protocol.md`):
   `ANALYZE → SPECIFY → PLAN → IMPLEMENT → UNIT-TEST → INTEGRATION-TEST →
   LAYOUT/UI-VERIFY → REGRESSION-CHECK`. A slice is done only when every gate is green.
3. **FE ↔ BE boundary** (`AGENTS.md` §2b): contract-first API, server-side truth for
   permissions, loyalty points, bookings and pricing; no business logic in views.
4. **Max-file-size guardrail** (`AGENTS.md` §2d): ≤ ~350 lines per code/doc module;
   split before growing.
5. **Dev/Test only** (`AGENTS.md` §2e): deterministic seeds, fictional data only,
   production stays AI-free.
6. **No Git commands by AI** (`AGENTS.md` + project convention).
7. **FinOps 85/12/3** (`finops/model-routing-table.md`): cheap/fast ≤ 85 %,
   medium/reasoning ≤ 12 %, frontier ≤ 3 % **only with explicit human approval** —
   none requested in this wave.

## Canonical documentation homes (Rev. 62 restructure)

| This wave file | Canonical 9-domain home |
|---|---|
| `../_New_Topics.md` (spec) | `../01_Vision_and_Concept/05_topic_intake_queue.md` §7 (intake row + link) |
| `../Open_New_Topics.md` (tasks) | `../01_Vision_and_Concept/06_active_tasks_and_checklist.md` (Rev. 63 note) |
| `../IMPLEMENTATION_STATUS.md` (status) | `../09_Testing_QA_and_Operations/04_implementation_status_tracker.md` §18 |
