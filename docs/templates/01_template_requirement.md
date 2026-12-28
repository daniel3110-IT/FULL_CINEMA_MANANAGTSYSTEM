---
title: Requirement Specification Template
type: template
version: 1.0
updated: 2026-12-17
---

# 01_template_requirement.md — Standardized Requirement Specification Template

> **How to use:** copy this file to `requirement_<name>.md` inside
> `docs/00_future_project/` (or a main project folder such as `Redesign_UI_UX/`).
> Replace every `«placeholder»`. Delete the guidance blockquotes once filled.
> Status tags: `DRAFT` → `READY` → `IN PROGRESS` → `IMPLEMENTED` (see `_New_Topics.md`).
> Language: **English only** (quoted German UI labels stay). Docs style: `docs/architecture/guidelines/GUIDELINES.md`.

---

# Requirement — «Short, imperative title»

> Status: «DRAFT | READY | IN PROGRESS | IMPLEMENTED» · «DD.MM.YYYY» · «Workstream»
> Source: «where did this come from — `_New_Topics.md` item N, client order, roadmap milestone»
> Main project (if any): «e.g. `Redesign_UI_UX/` — otherwise: standalone»

## Goal

«One paragraph: the problem, why it matters, and the observable outcome when the work is done.»

## Scope

| In scope | Out of scope |
|---|---|
| «Concrete deliverable 1» | «Explicit non-goal 1» |
| «Concrete deliverable 2» | «Explicit non-goal 2» |

## Business rules

- «Hard constraint / policy the implementation must obey (project rule, RBAC, i18n, security).»
- «Reference the governing convention where one exists (e.g. `AGENT.md` §6, `CODING_GUIDELINES.md`).»

## Functional requirements

| # | Requirement | Priority |
|---|---|---|
| FR-1 | «…» | Must |
| FR-2 | «…» | Should |
| FR-3 | «…» | Could |

## Non-functional requirements

| # | Requirement | Target |
|---|---|---|
| NFR-1 | «Performance / accessibility / security / i18n» | «Measurable target» |

## Acceptance criteria

- «Objectively checkable condition 1 (a reviewer can run a command or inspect a file to verify it).»
- «Objectively checkable condition 2.»
- «Gates: `python3 tools/code_audit.py` exit 0; no new dependencies.»

## Dependencies & affected files (planned)

| Area | Path / item | Note |
|---|---|---|
| Route / page | `kino/pages/«…».php` | «…» |
| Controller / view | `kino/controllers/«…».php`, `kino/views/«…».php` | «…» |
| Schema | `kino/sql/cinehausdb.sql` (guarded, no second SQL file) | «…» |
| Docs to sync | `docs/…` | «…» |

## Implementation plan (draft)

1. «Step 1.»
2. «Step 2.»
3. «Step 3.»

## Verification gates

| Gate | Expectation |
|---|---|
| `python3 tools/code_audit.py` | exit 0 |
| «Relevant test / smoke / e2e» | «green / baseline unchanged» |
| «Manual / rendered check» | «no regression» |

## Roles & FinOps

- Lead: «`roles/…/…md`» · Support: «`roles/…/…md`»
- Tier: «Low / Mid» · High-End model: **No** · Cost ceiling: «≈ $… (see `docs/_project-templates/finops/FINOPS_MODEL_OPTIMIZATION_REPORT.md` §5)»

## Risks & open questions

- «Risk → mitigation.»
- **Open:** «decision still needed?»
