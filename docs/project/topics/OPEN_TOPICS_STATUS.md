# OPEN_TOPICS_STATUS.md — Governance Onboarding, Bugfix & Feature Slices (Rev. 65)

> **Baseline:** 2026-12-20 · **Wave:** Rev. 65 · **Language:** English.
> **Tier:** T3 · **Domain:** `01_software_engineering` · **Ledger:** [`../finops/ledger.md`](../../reference/finops/ledger.md)
> **Routing:** every task below was routed via [`../templates/roles/_routing_matrix.md`](../../templates/roles/_routing_matrix.md) §1 before acting.
> **Slice gates:** [`../../workflows/05-vertical-slice-protocol.md`](../../../workflows/05-vertical-slice-protocol.md).
> Legend: `TODO` open · `IN_PROGRESS` being worked · `DONE` slice fully green (code + verify log).
> **Rev. 83 wave register:** [`00_OPEN_TOPICS/Rev83_Unified_Luxury/04_SLICE_PLAN.md`](00_OPEN_TOPICS/Rev83_Unified_Luxury/04_SLICE_PLAN.md) — unified luxury UI/UX, MariaDB isolation, 5-container split (ADR-01…06 in the same folder).

## 1. Task register

| Task ID | Title | Assigned expert role(s) | Status |
|---|---|---|---|
| **OT-001** | Fix `PDOException: Unknown column 'LoyaltyTier'` in "Mein CineCube" (member center) | Database Engineer + Backend/PHP Engineer (`roles/engineering/senior-software-engineer.md`) | `DONE` |
| **OT-002** | RBAC: Admin access to Kassensystem (POS) + "Mein CineCube" admin-only/employee-denied | RBAC/Security Hardening Auditor (`roles/quality-docs/security-hardening-auditor.md`) + Backend/PHP Engineer + Frontend Engineer | `DONE` |
| **OT-003** | "Klassiker und Film-Kollektionen" exclusively inside Management Interface: Filmarchiv (sorting / grouping / filtering) | Solution Architect (`roles/architecture/senior-principal-software-architect.md`) + Backend/PHP Engineer + UI/UX Designer (`roles/design-ux/senior-ui-ux-designer.md`) | `DONE` |
| **OT-004** | Dead-code cleanup after OT-003: remove unrouted public collections/classics MVC files + align verifiers/tests/RBAC matrix | Backend/PHP Engineer (`roles/engineering/senior-software-engineer.md`) | `DONE` |
| **OT-005** | Stale Phase-4 poster guard aligned with Rev. 64 generated assets (found in the full-suite sweep) | Backend/PHP Engineer (`roles/engineering/senior-software-engineer.md`) | `DONE` |
| **OT-006** | Rev. 104 home/program/gallery redesign — programme date window (`?tage=7\|14\|30`), premiere slot preview limit, Tier-1 poster + gallery artwork, gallery lightbox, `program.css` typography | UI/UX Designer (`roles/design-ux/senior-ui-ux-designer.md`) + Backend/PHP Engineer + Frontend Engineer | `DONE` |

---

> **Rev. 84 wave register:** [`00_OPEN_TOPICS/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md`](00_OPEN_TOPICS/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md) — CineHouse Enterprise Expansion (gastronomy, bar, payroll, modes, Talk/AI).
> **Archived OT detail (Rev. 65):** [`00_OPEN_TOPICS/OPEN_TOPICS_STATUS_rev65_archive.md`](00_OPEN_TOPICS/OPEN_TOPICS_STATUS_rev65_archive.md).

## 2. Rev. 83–85 waves & Deepdrift audit (status snapshot 2026-12-24)

| Wave | Register | Status |
|---|---|---|
| Rev. 83 Unified Luxury (UI, DB isolation, 5-container split) | `00_OPEN_TOPICS/Rev83_Unified_Luxury/04_SLICE_PLAN.md` | implemented; S16 data-gateway lockdown transitional (`CINEHAUS_DATA_MODE=direct`) |
| Rev. 84 CineHouse Expansion | `00_OPEN_TOPICS/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md` | implemented (`09_COMPLETION_REPORT.md`) |
| Rev. 85 ContainerControl standalone | `00_OPEN_TOPICS/Rev85_ContainerControl_Standalone/` | completed (`03_completion_report.md`, 530 tests green); Python package archived in Rev. 86 |
| Rev. 85 IAM/i18n/multi-instance hub | `00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration/` | code landed; docs synced by Deepdrift 2026-12-24 |
| Rev. 86 ContainerControl native Rust GUI | `00_OPEN_TOPICS/Rev86_ContainerControl_Rust/` | completed (`02_completion_report.md`; cargo check/clippy/test green, 35 Rust + 39 legacy tests) |
| Deepdrift audit 2026-12-24 | `docs/reference/deepdrift_reports/01…06` + root system docs | audit/docs done; implementation roadmap P0–P5 in report 06 |
| Rev. 104 Home/Program/Gallery redesign (2026-12-27) | OT-006 in this register | implemented: programme date window (default 14 d — was 1,818 day accordions / 34.7 MB HTML), home premiere slot preview (1.05 MB → 92 KB), Tier-1 posters for Life/Parasite, 8 gallery artworks (ComfyUI/PhotoCraft/VectorCraft flatpaks unavailable on the audit host), gallery lightbox, `program.css` typography |
