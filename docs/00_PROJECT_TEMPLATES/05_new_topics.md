---
title: Topic Intake Queue Template
type: template
version: 1.0
updated: 2026-12-17
---

# 05_new_topics.md — Topic Intake Queue (template)

> Copy this file to `docs/00_future_project/_New_Topics.md` of a new project.
> The user adds numbered items (`1…n`) here; the AI agent turns each `[NEW]`
> item into a standardized `requirement_<name>.md` (see §Automated parsing rules).
> **No Git Actions by AI** — all Git/GitHub operations are manual by the user.

## 1. How the user adds a topic

Under §3 add one line, numbered `1…n`:
`- [NEW] <topic> — <context> | target: <project-or-standalone>`

## 2. Automated parsing rules (for the AI agent)

1. Read `docs/00_future_project/README.md`, `AGENTS.md`, `_project-templates/`
   and `docs/00_PROJECT_TEMPLATES/` first.
2. For every `[NEW]` item: generate `requirement_<name>.md` using
   `01_template_requirement.md` (snake_case English name) inside the named target
   project folder (must exist) or standalone in `docs/00_future_project/`.
3. Mark the line `[PROCESSED]` and link the generated file.
4. Never skip a `[NEW]` item; never invent a target folder; run no Git command.

## 3. Intake queue

| # | Status | Topic | Target | Requirement file |
|---|---|---|---|---|
| 1 | [NEW] | «example — replace when adding real topics» | «standalone / <Project>» | «—» |

## 4. Raw notes

«Free-form notes, links, references — optional.»

---

| Tag | Meaning |
|---|---|
| `[NEW]` | Raw topic — not yet turned into a requirement |
| `[PROCESSED]` | Requirement file generated (`requirement_<name>.md`) |
| `[HANDED OVER]` | Requirement moved to `docs/01_project_requirements/` |
| `[DECLINED]` | Out of scope / not pursued (keep with a one-line reason) |
