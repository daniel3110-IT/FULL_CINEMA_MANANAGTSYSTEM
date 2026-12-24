# OPEN_TOPICS_STATUS.md — Governance Onboarding, Bugfix & Feature Slices (Rev. 65)

> **Baseline:** 2026-12-20 · **Wave:** Rev. 65 · **Language:** English.
> **Tier:** T3 · **Domain:** `01_software_engineering` · **Ledger:** [`../finops/ledger.md`](../finops/ledger.md)
> **Routing:** every task below was routed via [`../00_PROJECT_TEMPLATES/roles/_routing_matrix.md`](../00_PROJECT_TEMPLATES/roles/_routing_matrix.md) §1 before acting.
> **Slice gates:** [`../../workflows/05-vertical-slice-protocol.md`](../../workflows/05-vertical-slice-protocol.md).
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

---

> **Rev. 84 wave register:** [`00_OPEN_TOPICS/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md`](00_OPEN_TOPICS/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md) — CineHouse Enterprise Expansion (gastronomy, bar, payroll, modes, Talk/AI).
> **Archived OT detail (Rev. 65):** [`00_OPEN_TOPICS/OPEN_TOPICS_STATUS_rev65_archive.md`](00_OPEN_TOPICS/OPEN_TOPICS_STATUS_rev65_archive.md).
