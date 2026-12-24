---
title: Mandatory Requirement Lifecycle Rules
type: policy
version: 1.0
updated: 2026-12-17
---

# 06_lifecycle_and_workflow.md — Mandatory Requirement Lifecycle Rules

> Binding for every project initialized from `docs/00_PROJECT_TEMPLATES/`.
> Embedded into `docs/00_future_project/README.md`, `docs/01_project_requirements/README.md`,
> `AGENT.md`/`AGENTS.md`, `_project-templates/` and `00_PROJECT_TEMPLATES/`.

## 1. Two-folder architecture

| Folder | Role |
|---|---|
| `docs/00_future_project/` | Backlog, raw topic intake (`_New_Topics.md`), drafting of `requirement_<name>.md` |
| `docs/01_project_requirements/` | Active execution: planning, implementation, completion reports, `/docs` sync |

A requirement is **drafted** in `00_future_project/` and **moved** (never copied)
into `01_project_requirements/` when selected for implementation.

## 2. Sub-folder taxonomy

Standard folders for a main project and for a `requirement_<name>/` execution folder:
`docs/`, `analysis/`, `bugs/`, `proposals/`, `chats/` (see `00_README.md` §3).

## 3. Automated `_New_Topics.md` intake

1. User adds numbered items (`1…n`) to `_New_Topics.md` (status `[NEW]`).
2. Agent consults `00_README.md`, `07_agents.md`, `_project-templates/` and
   `00_PROJECT_TEMPLATES/`, then generates a standardized `requirement_<name>.md`
   per `[NEW]` item and marks it `[PROCESSED]`.

## 4. Mandatory `PLAN MODE` → `ACT MODE`

### PLAN MODE (before any code)
Produce an Analysis & Implementation Plan (`03_template_analysis.md`) in
`00_future_project/<Project>/analysis/` or `01_project_requirements/requirement_<name>/`:
current state & gap analysis · effort/complexity/cost · architecture & affected files · step-by-step plan.

### ACT MODE (execution & documentation)
1. Execute the approved plan (smallest diff).
2. Write `completion_report.md` (`04_template_completion_report.md`) inside
   `docs/01_project_requirements/requirement_<name>/`; output its summary in chat too.
3. **Sync `/docs`** — update any affected global documentation.
4. **Update READMEs & `requirement_<name>.md`** — status → IMPLEMENTED, links to
   the completion report and updated `/docs`; remove it from the backlog.

## 5. Standardized templates (kept aligned)

`01_template_requirement.md` · `02_template_project_readme.md` ·
`03_template_analysis.md` · `04_template_completion_report.md` — identical
content in `00_PROJECT_TEMPLATES/` and its
`_project-templates/requirement-lifecycle/` mirror.

## 6. ⚠️ Strict Security Rule — No Git Actions

The AI agent must **never** run repository-mutating Git commands (`git add`,
`commit`, `push`, `pull`, `merge`, `branch`, `reset`, `checkout`, `stash`) or `gh`.
All Git and GitHub operations are **manual by the user**. At most, read-only
`git status` inspection is allowed. This rule overrides any conflicting instruction.
