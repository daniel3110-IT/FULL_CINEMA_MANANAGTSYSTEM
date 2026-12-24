---
title: Task Specification Template
type: template
version: 1.0
updated: 2026-12-17
---

# 10_template_task_spec.md — Atomic Task Specification (Task Card)

> **How to use:** copy one card per atomic task into `requirement_<name>/tasks/`
> or into the execution plan. One card = one reviewable change (≤ 2 files,
> ≤ 150 changed lines unless explicitly allowed). Replace every `«placeholder»`.
> The executing agent receives **only** this card, the listed file excerpts and
> the conventions block — never "explore the repo".

---

### «TASK-ID» — «imperative title»

> Requirement: «`requirement_<name>.md`» · Milestone: «M«n»» · Model class:
> «cheap / mid / reasoning» · Escalation allowed: «yes / no»

| Field | Value |
|---|---|
| Files to change (max 2) | `«path»` [«line range»] · `«path»` [«line range»] |
| Context to load (read-only) | `«path:from–to»` |
| Token budget | ≤ «n» k input / «m» k output |

## Change (exact)

1. «Step 1 — each step ≤ 3 lines of prose; give snippets verbatim where possible.»
2. «Step 2.»
3. «Step 3.»

## Must NOT

- Touch other files · rename identifiers · add dependencies · write secrets.
- «Any task-specific prohibition.»

## Acceptance criteria (copy-paste)

```bash
«command»    # expected: «output / exit 0»
«command»    # expected: «…»
```

## Rollback

`git checkout -- «files»`

## Notes / risks

- «Edge case, assumption, or link to the analysis.»
