# Phase 00 — Bootstrap & Inventory (Gate for all phases)

> Status: **IN PROGRESS** · Started: 16.12.2026 · Master plan: see `README.md` (this folder)

## 1. Objective

Establish a safe, verifiable baseline before any workstream starts:

1. Write all phase plan files + initialize `chat_handoff/EXTERNAL_CHAT_HANDOFF.md`.
2. Produce the **complete repository inventory** (file/LOC per directory, dev/test asset candidates).
3. Extract the **OpenRouter usage data** from the two PDFs in `~/Downloads/`
   (`explorer_total_usage_2026-11-15_2026-12-15.pdf` + `(1)`) — empirical FinOps baseline.
4. Record the **git baseline** (branch, HEAD, uncommitted changes) so no hard-won fix
   can be lost. Record the known smoke baseline (47/49 — 2 pre-existing seat-data deviations).

## 2. Target files (created / touched)

| File | Action |
|---|---|
| `finel_prozese_plaung/00..05_*.md` (this file + 5 more) | create |
| `finel_prozese_plaung/README.md` | create |
| `finel_prozese_plaung/chat_handoff/EXTERNAL_CHAT_HANDOFF.md` | create + maintain |
| `finel_prozese_plaung/chat_handoff/inventory_<date>.md` | create (measured data) |
| `finel_prozese_plaung/chat_handoff/finops_pdf_extract_<date>.md` | create (PDF data) |

## 3. Assigned role

`strategy-management/senior-coordinator.md` (cross-role orchestration / hand-offs)
— registry: `docs/01_project_requirements/rcode_capture-code-implementer/_project_projekt_manahmet tempalet/roles/`

## 4. Model tier

**Low** (worker: DeepSeek V4.1 Flash or local Qwen4 35B A3B) — **High-End required: No.**
Justification: purely mechanical write/inventory/extract work, no multi-file reasoning.

## 5. Step-by-step checklist — COMPLETED 16.12.2026

- [x] Create `finel_prozese_plaung/` files 00–05 + `README.md`
- [x] Create `chat_handoff/EXTERNAL_CHAT_HANDOFF.md` (initial state)
- [x] Full tree inventory: measured — 760 files / 76 840 lines (excl. caches) → `chat_handoff/inventory_2026-12-16.md`
- [x] Git baseline: branch `master`, HEAD `32c9623`; uncommitted docs reorganisation noted (never revert)
- [x] Extract PDF usage data — `pdftotext` not installed → stdlib Python CID extractor → `chat_handoff/finops_pdf_extract_2026-12-16.md` (TOTAL $73.91 / 2.056 B tokens / 7,066 requests)
- [x] Known-gates snapshot — recorded (smoke baseline 47/49 from AGENT.md; live run deferred to first phase that needs the stack)
- [x] Handoff updated with phase-0 results

## 6. Verification criteria

- All plan files exist and are linked from `README.md` in this folder.
- Inventory numbers are **measured** (dated), not estimated.
- PDF extract file contains the per-model spend table (24h/7d/30d or as far as the PDF allows) and matches the dashboard screenshot totals ($73.91 / 7 days).
- Git baseline recorded in the handoff.

## 7. Handoff duty

After completion: update `chat_handoff/EXTERNAL_CHAT_HANDOFF.md` §Progress (Phase 0 → DONE),
write a timestamped snapshot, and move to `01_phase_system_audit.md`.
