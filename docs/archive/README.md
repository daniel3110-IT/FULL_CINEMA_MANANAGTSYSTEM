# Archive — Superseded Documentation (Reference Only)

> **Status:** archived, not maintained. The active documentation hub is
> [`../01_project_topics/`](../01_project_topics/).
> Kept for historical traceability only — do not link here from active docs
> except to explain history.

## Why this archive exists

Until Rev. 64, the documentation was spread across several generations of
folders that partially duplicated each other. Rev. 65 consolidated the active
hub into the 9-domain structure under [`../01_project_topics/`](../01_project_topics/)
and marked the older hubs as archived.

## What is archived (in place)

These folders still remain in the tree at their original paths with this README
as the deprecation pointer:

| Path | Content | Superseded by |
|---|---|---|
| `../02_architecture_and_design/` | old architecture docs (per-topic reference) | `01_project_topics/02_Architecture_and_SystemDesign/` + `03_Database_and_DataModels/` + `04_Backend_and_API/` |
| `../flach/` | Rev. 32 standardisation suite (English, 12 files) | `01_project_topics/` (9-domain structure) |
| `../legacy/` | old school project docs (`PLAN.md`, `LOADSHEET.md`, `UI_MODERNIZATION.md`) | historical — never replaced |

> Earlier hubs `00_future_project/` and `01_project_requirements/` were already
> removed before Rev. 65; their active content lives in
> `01_project_topics/01_Vision_and_Concept/` (intake queue, roadmap, active
> tasks).

## Notes on duplicated content

- `flach/ARCHITECTURE.md` → superseded by `01_project_topics/02_Architecture_and_SystemDesign/01_high_level_architecture.md`.
- `flach/SECURITY_AUDIT.md` / `TESTING_AND_QA.md` → active versions live in
  `docs/guidelines/SECURITY_AUDIT.md` and `docs/guidelines/TESTING_AND_QA.md`.
- `02_architecture_and_design/05_api_documentation.md` → current API contracts
  in `01_project_topics/04_Backend_and_API/03_endpoints_specification.md` and
  `kino/api/openapi.yaml`.
- `02_architecture_and_design/02_data_model.md` → current ERD in
  `01_project_topics/03_Database_and_DataModels/01_er_diagram_and_overview.md`.

## Rule

- Archive content is **reference only** — never update it for new features.
- If you find a fact you need in an archived file, copy the essence into the
  active hub document and link the archived source if useful.

---

*Created: Rev. 65 (2026-12-21) — documentation overhaul.*
