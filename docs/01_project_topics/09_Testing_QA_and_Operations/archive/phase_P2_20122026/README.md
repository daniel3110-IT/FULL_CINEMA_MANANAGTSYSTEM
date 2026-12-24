# Phase P2 (2026-12-20) — Structural Refactoring, Security & Test Widening

> **Cycle:** Deepdrift Report 2026-12-19 (audit baseline: `docs/Deepdrift_Reports/Report_19122026/`)
> **Phase P1 (Rev. 52):** executed and verified against the live Docker stack (see `00` §0 / `05` §0).
> **This folder:** Phase P2 planning + patch design + verification report — the open items left after Phase P1.

## Contents

| Document | Scope |
|---|---|
| [`P2_PHASE_PLAN.md`](./P2_PHASE_PLAN.md) | Master Phase P2 plan — every open ID, target file, acceptance gate |
| [`P2.1_BACKEND_DB_NEXTCLOUD_PATCHES.md`](./P2.1_BACKEND_DB_NEXTCLOUD_PATCHES.md) | B-09, B-11, B-12, B-13, B-15, B-17, B-18, N-02 |
| [`P2.2_SECURITY_PHP85_PATCHES.md`](./P2.2_SECURITY_PHP85_PATCHES.md) | S-04, S-08, S-09, Q-2 … Q-10 |
| [`P2.3_UI_UX_PATCHES.md`](./P2.3_UI_UX_PATCHES.md) | UI-2 … UI-10 |
| [`P2.4_DEVOPS_QE_PATCHES.md`](./P2.4_DEVOPS_QE_PATCHES.md) | DV-4 … DV-11, `code_audit.py` widening |
| [`P2_VERIFICATION_REPORT.md`](./P2_VERIFICATION_REPORT.md) | Gate results (filled in during ACT MODE) |

## Preserved policies

- **B-08** (live PayPal/Stripe adapters) stays gated on simulation mode.
- **No Git writes by the AI:** recommended `git rm --cached` cleanup is listed for the human owner only.
- **No secrets in docs:** never copy `.env` values.
