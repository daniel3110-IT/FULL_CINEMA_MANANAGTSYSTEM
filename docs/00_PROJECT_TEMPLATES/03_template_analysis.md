---
title: Deep-Dive Technical / UX Analysis Template
type: template
version: 1.0
updated: 2026-12-17
---

# 03_template_analysis.md — Deep-Dive Technical / UX Analysis Template

> **How to use:** copy to `analysis/<topic>_analysis.md` (project level) or
> `<requirement_name>/analysis/<topic>.md` (single requirement). Replace all
> `«placeholder»`. This is the **PLAN MODE** artefact required before any
> implementation — save it before entering `ACT MODE`.

---

# Analysis — «topic»

> Status: «ANALYSIS / PLANNING / APPROVED» · «DD.MM.YYYY» · Author: «role»
> Requirement: «`requirement_<name>.md`» · Mode: **PLAN MODE**

## 1. Current state & gap analysis

| Area | Current state (with evidence) | Gap to target |
|---|---|---|
| «UI / component» | «what exists today — cite file/line» | «what is missing» |
| «Data / schema» | «…» | «…» |
| «Auth / RBAC» | «…» | «…» |

### Findings

- **F-1** «Finding with evidence (file path).»
- **F-2** «…»

## 2. Effort, complexity & cost estimation

| Task | Complexity | Estimated effort | Notes |
|---|---|---|---|
| «Task 1» | Low / Mid / High | «≈ h / days» | «…» |

| Dimension | Assessment |
|---|---|
| Overall complexity | Low / Mid / High |
| Model tier | «cheap / mid / reasoning — High-End: No unless justified» |
| Cost ceiling | «≈ $… (see FINOPS report §5)» |
| Risk | «…» |

## 3. Technical architecture & affected files

| Layer | Path | Change |
|---|---|---|
| Route / page | `kino/pages/«…».php` | «…» |
| Controller | `kino/controllers/«…».php` | «…» |
| View | `kino/views/«…».php` | «…» |
| CSS / JS | `kino/assets/css/«…»`, `kino/assets/js/«…»` | «…» |
| Schema | `kino/sql/cinehausdb.sql` | «guarded, no second SQL file» |
| Docs to sync | `docs/…` | «…» |

### Dependencies & constraints

- «Does this touch the FE↔BE contract (`docs/02_architecture_and_design/10_frontend_backend_contract.md`)?»
- «Project rules that constrain the design (no framework, no CDN, `__t()`, `e()`, CSRF, audit()).»

### Risks

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| «…» | «…» | «…» | «…» |

## 4. Phased execution plan

| Phase | Steps | Exit condition |
|---|---|---|
| 1 | «…» | «…» |
| 2 | «…» | «…» |

## 5. Open questions / decisions

- **Open:** «…»
- **Decision:** «…» (recorded «date»)
