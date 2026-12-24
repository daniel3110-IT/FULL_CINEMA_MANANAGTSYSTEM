# requirement_admin_management_refactoring — Admin & Management Interface Refactoring (Rev. 57)

> Status: ACTIVE · 20.12.2026 · Owner: project maintainer (AI-assisted: PLAN → ACT)
> Hub: `docs/01_project_topics/` · Execution hub: `docs/01_project_topics/requirement_admin_management_refactoring/`

## 1. Goal

Cleanly separate the Admin-Interface (`?seite=admin_panel` + `?seite=admin_users`) from
the Management-Interface (`?seite=management` + sub-routes), give both interfaces the
same panel shell/layout (full viewport width), remove redundant dashboard cards, refactor
the public News page into a split-screen layout (news articles | RSS feed) and speed up
page loads (RSS cache fallback, asset cache-busting, session lock release).

## 2. Folder structure

| Path | Purpose |
|---|---|
| `README.md` | This overview |
| `requirement_admin_management_refactoring.md` | Requirement specification (FR-1..FR-7) |
| `plan.md` | PLAN-MODE analysis and implementation blueprint |
| `act.md` | ACT-MODE completion report |

## 3. Requirements in this project

| Requirement | Scope | Status |
|---|---|---|
| `requirement_admin_management_refactoring.md` | Admin cleanup, management parity, full-width layout, news split-screen, performance, docs | IMPLEMENTED |

## 4. Roadmap

| Phase | Deliverable | Requirement | Status |
|---|---|---|---|
| 1 | Admin-Interface cleanup (nav, quick links, `admin_users`) | `requirement_admin_management_refactoring.md` | DONE |
| 2 | Management-Interface shell parity + "Bereiche" removal | `requirement_admin_management_refactoring.md` | DONE |
| 3 | Full-width panel layout | `requirement_admin_management_refactoring.md` | DONE |
| 4 | News split-screen layout | `requirement_admin_management_refactoring.md` | DONE |
| 5 | Performance & caching | `requirement_admin_management_refactoring.md` | DONE |
| 6 | Documentation sync | `requirement_admin_management_refactoring.md` | DONE |

## 5. Linked documents

- Templates: [`../_project-templates/README.md`](../../../02_Architecture_and_SystemDesign/slice_blueprints/README.md) (mirror of `docs/00_PROJECT_TEMPLATES/`)
- Hub: [`../README.md`](../README_hub_rev61_snapshot.md)
- Status tracker: [`../IMPLEMENTATION_STATUS.md`](../../04_implementation_status_tracker.md)

## 6. Security rule (mandatory)

> **No Git Actions by AI.** The AI agent must never run `git add`, `git commit`,
> `git push`, `git pull`, `git merge`, `git branch`, `git reset`, `git checkout`,
> `gh`, or any other repository-mutating command. All Git and GitHub actions are
> performed **manually by the user**. At most, read-only inspection (`git status`)
> is allowed. See `AGENT.md` and `docs/01_project_topics/README.md`.
