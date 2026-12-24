# `_project-templates/` — Rev. 59–60 Slice Blueprint Index

> **Cycle:** Rev. 59–60 (planned 20.12.2026) · **Mode:** PLAN artefacts produced by
> `qwen/qwen3.6-plus` (PLAN) for execution by `deepseek/deepseek-v4.1-flash-1214` (ACT).
> **Authoritative spec:** [`../../01_Vision_and_Concept/05_topic_intake_queue.md`](../../01_Vision_and_Concept/05_topic_intake_queue.md) §5 (technical specification,
> Mermaid diagrams, DB schema changes).
> **Task checklist:** [`../../01_Vision_and_Concept/06_active_tasks_and_checklist.md`](../../01_Vision_and_Concept/06_active_tasks_and_checklist.md) (atomic tasks with
> acceptance criteria and verification commands).
> **Status audit:** [`../../09_Testing_QA_and_Operations/04_implementation_status_tracker.md`](../../09_Testing_QA_and_Operations/04_implementation_status_tracker.md) §14.

## Slice blueprints (implementation order)

| # | File | Workstream | Rev. | Depends on | Scope |
|---|---|---|---|---|---|
| S1 | [`01_ui_navigation_stats_receipts.md`](01_ui_navigation_stats_receipts.md) | W1 — layout, UI cleanup, page speed | 59 | – | `<aside>` sidebar + KI-Leiste slot, collapsible groups (`<details>`), management header cleanup ("Meine Rechte", "Was ist jetzt zu tun?") to top, unified statistics with search + collapsible sections, receipts multi-page preview + inline layout controls, employees/AI page fixes, asset + query caching |
| S2 | [`02_kassensystem_pos_and_seat_booking.md`](02_kassensystem_pos_and_seat_booking.md) | W2 — standalone Kassensystem | 60A | S1 | Rename "Kasse & Verkauf" → "Kassensystem", standalone workspace + muted palette, Film → Uhrzeit → Saal → Saalplan with `Sitzsperre`, Bar/Karte simulation, atomic checkout, `pos.use` permission on the Kasse role (`box_office`), Admin POS config, Dev/Test terminal simulator |
| S3 | [`03_external_saas_links_and_ldap.md`](03_external_saas_links_and_ldap.md) | W3 — external links + LDAP | 60B | S1 (nav slot) | `ExternerLink` table + Admin CRUD + Management page, `${ENV}` URL resolution (no hardcoded Docker addresses), LDAP-group gating |
| S4 | [`04_dev_test_credentials_and_control_gui.md`](04_dev_test_credentials_and_control_gui.md) | W4 — credentials + control GUI | 60C | S2 (payment-sim data) | `dev_and_test/credentials/` split + machine-readable `credentials.json`, root `test_credentials.md` pointer, 3-group control GUI layout, Bar/Karte simulator toggles, zero-error Dev/Test startup |
| S5 | [`02b_pos_payment_simulator_container.md`](02b_pos_payment_simulator_container.md) | W5 — dedicated POS payment simulator container | 61 | S2 | `cinehaus-pos-simulator` Docker service (Bar & Karte HTTP/JSON API), PHP gateway client, Admin POS test panel, GUI Sim ▶/■, Dev/Test-only boundary |
| — | [`05_act_mode_prompt_deepseek.md`](05_act_mode_prompt_deepseek.md) | handover | — | — | Ready-to-paste ACT-MODE prompt for `deepseek/deepseek-v4.1-flash-1214` |

## Existing lifecycle templates (unchanged)

See [`README.md`](README.md): `template_requirement.md`, `template_project_readme.md`,
`template_analysis.md`, `template_completion_report.md`.

## Rules that bind every slice

1. **No code without a plan entry** — each task ID in `../../01_Vision_and_Concept/06_active_tasks_and_checklist.md` maps to a file
   listed in its slice blueprint.
2. **Server-side truth** — seat availability, ticket pricing and payment state are computed in
   PHP; the browser never decides them.
3. **Design tokens only** — no hardcoded hex outside `app/assets/css/tokens.css`.
4. **Idempotent schema** — every DDL change in `app/sql/cinehausdb.sql` is
   `CREATE TABLE IF NOT EXISTS` or a guarded `information_schema` ALTER; seeds use `INSERT IGNORE`.
5. **No Git actions by AI** — see `docs/01_project_topics/README.md` §9.
6. **Host-gate honesty** — if `php -l` cannot run (host lacks the php CLI), record
   `UNVERIFIED (host gate: php CLI not installed)` and run
   `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` instead.
7. **Production boundary** — credentials and test data stay under `dev_and_test/`;
   Production never imports them and mounts only `app/`.
8. **English only** in documentation; German stays in quoted UI labels.
