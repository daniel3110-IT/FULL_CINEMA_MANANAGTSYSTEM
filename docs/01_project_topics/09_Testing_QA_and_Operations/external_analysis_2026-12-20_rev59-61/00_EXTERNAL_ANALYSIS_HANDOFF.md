# External Analysis Handoff — Rev. 59–61 (20.12.2026)

> **Purpose:** handoff package for an external (human or AI) review of the Rev. 59–61
> workstreams. Everything an external reviewer needs is referenced or included here.
> **Date:** 20.12.2026 · **Project:** `FULL_CINEMA_MANANAGTSYSTEM` (PHP 8.5 · MariaDB 11.4 · Apache 2.4)
> **Model routing used:** PLAN `qwen/qwen3.6-plus` → ACT `deepseek/deepseek-v4.1-flash-1214` (85/12/3 envelope).

## 1. Package inventory (10 files incl. README, ≤ 10)

| File | Content |
|---|---|
| `README.md` | folder index (links all files) |
| `00_EXTERNAL_ANALYSIS_HANDOFF.md` | this entry point (scope, reading order, limitations) |
| `01_FEATURE_MATRIX_REV59-61.md` | feature status matrix S1–S5 with files/tasks |
| `02_ARCHITECTURE_DELTA_REV59-61.md` | new routes, tables, permissions, files (new/changed) |
| `03_SECURITY_POSTURE_REV61.md` | RBAC, Dev/Test boundary, findings register |
| `04_VERIFICATION_EVIDENCE_REV59-61.md` | planned gates, runner script, expected results, UNVERIFIED status |
| `05_OPEN_ITEMS_AND_RISKS.md` | open points, known limitations, accepted risks |
| `06_POS_SIMULATOR_CONTRACT.md` | HTTP/JSON contract of the POS simulator container |
| `07_CHAT_EXPORT_REV59-61.md` | summarized AI session transcript (plan → act → polish) |
| `08_CODE_METRICS_REV61.md` | change-derived metrics + measurement commands |

## 2. Reading order for the external reviewer

1. `docs/01_project_topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md` §14–16 (planning audit → implementation record)
2. `docs/01_project_topics/01_Vision_and_Concept/05_topic_intake_queue.md` §5–6 (technical specifications)
3. `docs/01_project_topics/01_Vision_and_Concept/06_active_tasks_and_checklist.md` (task checklist S1–S5 + progress logs)
4. Slice blueprints: `_project-templates/01…`, `02…`, `02b…`, `03…`, `04…`
5. This package (00 → 08)

## 3. Scope audited

| Slice | Rev. | Scope |
|---|---|---|
| S1 | 59 | `<aside>` sidebar + KI-Leiste slot, collapsible panels, management header cleanup, unified statistics, receipts preview + layout controls, page speed (Cache-Control, defer, stats cache) |
| S2 | 60A | Standalone **Kassensystem** (`admin_pos`): seat map + `Sitzsperre`, Bar/Karte payment, atomic checkout, 5 register modules, `admin_pos_config`, `pos.use` (Kasse role) |
| S3 | 60B | External SaaS links (`ExternerLink`): admin CRUD + management page, `${VAR}`-resolution, group gating |
| S4 | 60C | `dev_and_test/credentials/` (8 files + `credentials.json`), root pointer, 3-group control GUI, POS sim panel (Bar/Karte) |
| S5 | 61 | Dedicated Docker container `cinehaus-pos-simulator` (`services/pos_payment_simulator/`), PHP gateway client, Admin test panel, GUI simulation group |

## 4. Critical limitation (read first)

**All automated gates are UNVERIFIED.** The host shell integration hung in every session
(commands never returned output). Every code change was verified by **read-back** only.
The external reviewer should run `bash dev_and_test/tests/verify_rev59_61.sh` first
(see `04_VERIFICATION_EVIDENCE_REV59-61.md`).

## 5. Ground rules for the analysis

- Production stays AI-free and simulator-free (`dev_and_test/`, `services/` are Dev/Test only).
- No Git commands were executed by the AI (project rule); all changes are working-tree edits.
- Evidence = file paths + line anchors in the referenced docs; this package summarises, it does not duplicate the blueprints.
