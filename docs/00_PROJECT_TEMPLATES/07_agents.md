---
title: Requirement-Lifecycle Agent Contract
type: policy
version: 1.0
updated: 2026-12-17
---

# 07_agents.md — Requirement-Lifecycle Agent Contract (template)

> Copy the lifecycle sections into your project's `AGENT.md`/`AGENTS.md`.
> Invariant layer: `docs/00_PROJECT_TEMPLATES/_project-templates/AGENTS.md`.
> Binding rules: `06_lifecycle_and_workflow.md`.

## Two-folder architecture

| Folder | Role |
|---|---|
| `docs/00_future_project/` | Backlog, `_New_Topics.md` intake, drafting `requirement_<name>.md` |
| `docs/01_project_requirements/` | Active execution: `requirement_<name>/` sub-folder, planning, implementation, completion report, `/docs` sync |

## `_New_Topics.md` intake

When the user adds items (`1…n`) to `docs/00_future_project/_New_Topics.md` and
triggers processing: consult `00_README.md`, `07_agents.md`, `_project-templates/` and
`docs/00_PROJECT_TEMPLATES/`, generate standardized `requirement_<name>.md`
files (target project folder if it exists, else standalone), mark `[PROCESSED]`.

## Implement a selected requirement (`01_project_requirements/`)

1. Create `docs/01_project_requirements/requirement_<name>/` and **move** the
   `requirement_<name>.md` into it.
2. **PLAN MODE first** — analysis + implementation plan (`03_template_analysis.md`).
3. **ACT MODE** — implement, write `completion_report.md`
   (`04_template_completion_report.md`), output the summary in chat, sync `/docs`,
   update READMEs and the requirement status.

## ⚠️ Strict Security Rule — No Git Actions

Never run repository-mutating Git commands (`git add`, `commit`, `push`, `pull`,
`merge`, `branch`, `reset`, `checkout`, `stash`) or `gh`. All Git and GitHub
operations are performed **manually by the user**. Read-only `git status` is the
only permitted exception. This rule overrides any conflicting instruction.
