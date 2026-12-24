# `_project-templates/` — Requirement lifecycle templates (local)

> Standardized templates for drafting and tracking requirements inside
> `docs/01_project_topics/`. Copy a template, replace the `«placeholders»`.
> **Aligned** with the canonical set in `docs/00_PROJECT_TEMPLATES/` (the
> numbered files `01_template_requirement.md` … `04_template_completion_report.md`
> carry numeric sort prefixes; the copies here keep the original copy-ready
> names) — see `docs/00_PROJECT_TEMPLATES/00_README.md`.

| Template | Use for | Typical destination |
|---|---|---|
| [`template_requirement.md`](template_requirement.md) | Standardized requirement specification | `docs/00_future_project/requirement_<name>.md` |
| [`template_project_readme.md`](template_project_readme.md) | Main-project overview README | `docs/00_future_project/<Project>/README.md` |
| [`template_analysis.md`](template_analysis.md) | Deep-dive technical/UX analysis (**PLAN MODE**) | `…/analysis/<topic>.md` |
| [`template_completion_report.md`](template_completion_report.md) | Implementation & completion report (**ACT MODE**) | `docs/01_project_requirements/requirement_<name>/completion_report.md` |

## Lifecycle at a glance

```
_New_Topics.md  →  requirement_<name>.md (00_future_project)  →  move to 01_project_requirements/requirement_<name>/
                →  PLAN MODE (analysis)  →  ACT MODE (code)  →  completion_report.md  →  /docs sync
```

## Rules

- **English only** (quoted German UI labels stay). Style: `docs/guidelines/GUIDELINES.md` §4.
- One topic = one requirement file; link instead of duplicating.
- **No Git Actions by AI** — all Git/GitHub operations are manual (see `AGENT.md`).
- The global, project-agnostic copy of these templates lives in `docs/00_PROJECT_TEMPLATES/`.

## Rev. 59–60 slice blueprints (cycle 20.12.2026)

The same folder also carries the implementation blueprints for the active planning cycle —
index: [`_INDEX.md`](_INDEX.md).

| File | Slice |
|---|---|
| [`01_ui_navigation_stats_receipts.md`](01_ui_navigation_stats_receipts.md) | S1 / Rev. 59 — sidebar + KI-Leiste, unified statistics, receipts preview, page speed |
| [`02_kassensystem_pos_and_seat_booking.md`](02_kassensystem_pos_and_seat_booking.md) | S2 / Rev. 60A — standalone Kassensystem, seat locking, Bar/Karte simulation |
| [`02b_pos_payment_simulator_container.md`](02b_pos_payment_simulator_container.md) | S5 / Rev. 61 — dedicated POS payment simulator Docker container (Bar & Karte HTTP/JSON API) |
| [`03_external_saas_links_and_ldap.md`](03_external_saas_links_and_ldap.md) | S3 / Rev. 60B — external links + LDAP gating |
| [`04_dev_test_credentials_and_control_gui.md`](04_dev_test_credentials_and_control_gui.md) | S4 / Rev. 60C — credentials split, control GUI 3 groups + POS simulator |
| [`05_act_mode_prompt_deepseek.md`](05_act_mode_prompt_deepseek.md) | ready-to-paste ACT-MODE prompt (`deepseek/deepseek-v4.1-flash-1214`) |
