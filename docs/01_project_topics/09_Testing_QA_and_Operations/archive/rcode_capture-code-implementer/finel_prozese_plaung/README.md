# finel_prozese_plaung — Final Process Planning (KI_CINEHAUS, Dec 2026)

> Phased execution plan for the master workstreams (WS1–WS6).
> **Handoff state:** `chat_handoff/EXTERNAL_CHAT_HANDOFF.md` (start of any new chat).
> Created: 16.12.2026 · Based on repo state Rev. 45.

## Phase files (execution order)

| # | File | Workstream | Status |
|---|---|---|---|
| 00 | `00_phase_bootstrap_and_inventory.md` | Bootstrap: plan files, inventory, PDF extract, git baseline | **DONE** |
| 01 | `01_phase_system_audit.md` | WS1 — System & dependency audit + `SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md` | **DONE** |
| 02 | `02_phase_finops_calibration.md` | WS2 — FinOps optimization report + effort recalibration | **DONE** |
| 03 | `03_phase_dev_test_consolidation.md` | WS3 — `dev_and_test/` consolidation + demo-data lifecycle | **DONE** (Docker-host gates pending) |
| 04 | `04_phase_github_template_export.md` | WS4 — Template audit + standalone GitHub export | **DONE** |
| 05 | `05_phase_mvp_and_roadmap.md` | WS6 — Lean MVP (M0) + modular roadmap (M1–M5) | **DONE** |

## Chat handoff (context persistence)

- `chat_handoff/EXTERNAL_CHAT_HANDOFF.md` — **always current state** (updated after every phase/step).
- `chat_handoff/inventory_2026-12-16.md` — measured repository inventory (Phase 0).
- `chat_handoff/finops_pdf_extract_2026-12-16.md` — OpenRouter usage data from the two PDFs (Phase 0).
- Snapshot rule: when a phase completes, write `chat_handoff/snapshot_<phase>_<date>.md`
  (copy of the handoff at that moment) so an interrupted session can be resumed exactly.

## Working rules

1. Guardrail: never regress working features (baseline: smoke 47/49 — 2 pre-existing seat deviations,
   e2e_core_only S0, e2e_rbac, `code_audit.py` exit 0).
2. Plan Mode = analyse only; Act Mode = execute phase by phase, log to the handoff.
3. Model routing: Low = DeepSeek V4.1 Flash / local Qwen4 35B A3B · Mid = DeepSeek V4 Pro ·
   High = only with explicit approval (Qwen3.6 Plus / Qwen4 Max). No automatic escalation.
4. Every phase file names: Objective · Target files · Role (from
   `../_project_projekt_manahmet tempalet/roles/`) · Model tier (High-End Yes/No) · Checklist · Verification.
