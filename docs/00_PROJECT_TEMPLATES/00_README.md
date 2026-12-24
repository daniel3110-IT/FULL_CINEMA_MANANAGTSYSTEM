---
title: Global Requirement-Lifecycle Templates
type: index
version: 1.0
updated: 2026-12-17
---

# 00_PROJECT_TEMPLATES — Global Requirement-Lifecycle Templates

> **Repository-wide, project-agnostic template set** for the requirement
> lifecycle. Future projects initialized from here inherit the same AI
> automation workflow. The four lifecycle templates also exist as copy-ready
> mirrors in [`_project-templates/requirement-lifecycle/`](_project-templates/requirement-lifecycle/README.md)
> and in `docs/01_project_topics/02_Architecture_and_SystemDesign/slice_blueprints/` (original file names);
> the numbered top-level files here are the canonical, sortable set.

## 1. What this folder contains

| File | Purpose |
|---|---|
| [`00_README.md`](00_README.md) | This index / entry point |
| [`01_template_requirement.md`](01_template_requirement.md) | Standardized requirement specification |
| [`02_template_project_readme.md`](02_template_project_readme.md) | Comprehensive project overview README |
| [`03_template_analysis.md`](03_template_analysis.md) | Deep-dive technical/UX analysis (**PLAN MODE**) |
| [`04_template_completion_report.md`](04_template_completion_report.md) | Implementation & completion report (**ACT MODE**) |
| [`05_new_topics.md`](05_new_topics.md) | Topic intake queue template (raw topics → requirements; copied into a project as `_New_Topics.md`) |
| [`06_lifecycle_and_workflow.md`](06_lifecycle_and_workflow.md) | The mandatory rules (two-stage architecture, taxonomy, PLAN/ACT, `/docs` sync, No-Git) |
| [`07_agents.md`](07_agents.md) | Agent contract for the requirement lifecycle in a new project |
| [`08_template_architecture.md`](08_template_architecture.md) | Architecture document template (context, components, data, contracts, decisions) |
| [`09_template_changelog.md`](09_template_changelog.md) | Changelog template (Keep a Changelog style, semantic versions) |
| [`10_template_task_spec.md`](10_template_task_spec.md) | Atomic task-specification / task-card template |
| [`11_template_meeting_notes.md`](11_template_meeting_notes.md) | Meeting notes template (agenda, decisions, action items) |
| [`12_template_retrospective.md`](12_template_retrospective.md) | Retrospective template (went well / improve / actions) |
| [`_project-templates/`](_project-templates/README.md) | Enterprise AI project template library (roles, tiers, workflows, blueprints, finops, skills) + `requirement-lifecycle/` mirror |

## 2. Two-stage repository architecture

```
docs/00_future_project/        →  backlog, intake (_New_Topics.md), requirement drafting
        │  (move a requirement when selected for implementation)
        ▼
docs/01_project_requirements/  →  active execution: requirement_<name>/ + planning + completion_report.md
```

## 3. Standard sub-folder taxonomy (main projects & requirement folders)

```
docs/         architecture, wireframes, design tokens, specifications
analysis/     UX audits, status assessments, cost/effort estimates, feasibility
bugs/         defects, visual regressions, issue tracking
proposals/    enhancement ideas, next steps, design alternatives
chats/        exported AI planning sessions, transcripts, decision logs
```

## 4. Mandatory rules (summary — full text: `06_lifecycle_and_workflow.md`)

- **PLAN MODE first** → analysis + implementation plan → then **ACT MODE**.
- **Sub-folder encapsulation:** `docs/01_project_requirements/requirement_<name>/`.
- **`/docs` synchronization** after every implementation.
- **⚠️ No Git Actions by AI:** all Git/GitHub operations are manual by the user
  (read-only `git status` at most).

## 5. Naming & ordering convention

| Pattern | Meaning |
|---|---|
| `NN_<name>.md` | Sortable document: two-digit order prefix, lowercase snake_case name |
| `NN_template_<kind>.md` | Reusable template — copy it, replace the `«placeholder»` values |
| `05_new_topics.md` | Project-level intake queue — copied into a project as `_New_Topics.md` |
| `_project-templates/` | Supporting template library (not part of the numbered lifecycle series) |
| `requirement_<name>.md` | Concrete requirement (project file), snake_case English name |

## 6. Alignment

The four lifecycle templates exist in three places and must stay in sync:

| Location | File names |
|---|---|
| `docs/00_PROJECT_TEMPLATES/` (canonical, sortable) | `01_template_requirement.md` … `04_template_completion_report.md` |
| `docs/00_PROJECT_TEMPLATES/_project-templates/requirement-lifecycle/` | `template_requirement.md` … `template_completion_report.md` |
| `docs/01_project_topics/02_Architecture_and_SystemDesign/slice_blueprints/` | `template_requirement.md` … `template_completion_report.md` |

When you change a template in one location, change the copies in the other two
in the same edit.
