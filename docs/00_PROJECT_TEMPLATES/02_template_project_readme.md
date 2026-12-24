---
title: Project Overview README Template
type: template
version: 1.0
updated: 2026-12-17
---

# 02_template_project_readme.md — Project Overview README Template

> **How to use:** copy to `README.md` of a main project folder inside
> `docs/00_future_project/<ProjectName>/`. Replace every `«placeholder»`.
> This file is the entry point for a grouped initiative (e.g. `Redesign_UI_UX/`)
> that bundles several `requirement_*.md` files. Keep it short — a table beats prose.

---

# «Project Name» — «one-line purpose»

> Status: «DRAFT | ACTIVE | HANDED OVER» · «DD.MM.YYYY» · Owner: «role / person»
> Backlog hub: `docs/00_future_project/` · Execution hub: `docs/01_project_requirements/`

## 1. Goal

«Two or three lines: the outcome this initiative delivers and why it is grouped here.»

## 2. Folder structure

| Path | Purpose |
|---|---|
| `README.md` | This overview |
| `requirement_*.md` | Requirement specifications (one per deliverable) |
| `docs/` | Architecture, wireframes, design tokens, specifications |
| `analysis/` | UX audits, status assessments, cost/effort estimates, feasibility |
| `bugs/` | UI/UX defects, visual regressions, issue tracking |
| `proposals/` | Enhancement ideas, next steps, design alternatives |
| `chats/` | Exported AI planning sessions, transcripts, decision logs |

## 3. Requirements in this project

| Requirement | Scope | Status |
|---|---|---|
| `requirement_«name».md` | «short scope» | «DRAFT / READY / IN PROGRESS / IMPLEMENTED» |

## 4. Roadmap

| Phase | Deliverable | Requirement | Status |
|---|---|---|---|
| 1 | «…» | `requirement_«name».md` | «…» |
| 2 | «…» | `requirement_«name».md` | «…» |

## 5. Handover rule to `docs/01_project_requirements/`

When a requirement is selected for implementation:

1. Create `docs/01_project_requirements/requirement_<name>/`.
2. **Move** the `requirement_<name>.md` file into that new folder (not copy).
3. Run the mandatory **PLAN MODE** (analysis + implementation plan) and then
   **ACT MODE** (implementation + `completion_report.md`) per
   `docs/01_project_requirements/README.md`.
4. Update this README and the parent `docs/00_future_project/README.md`.

## 6. Linked documents

- Templates: `docs/00_future_project/_project-templates/`
- Global templates: `docs/00_PROJECT_TEMPLATES/`
- Design system / guidelines: `docs/guidelines/DESIGN_SYSTEM.md`

## 7. Security rule (mandatory)

> **No Git Actions by AI.** The AI agent must never run `git add`, `git commit`,
> `git push`, `git pull`, `git merge`, `git branch`, `git reset`, `git checkout`,
> `gh`, or any other repository-mutating command. All Git and GitHub actions are
> performed **manually by the user**. At most, read-only inspection (`git status`)
> is allowed. See `AGENT.md` and `docs/00_future_project/README.md`.
