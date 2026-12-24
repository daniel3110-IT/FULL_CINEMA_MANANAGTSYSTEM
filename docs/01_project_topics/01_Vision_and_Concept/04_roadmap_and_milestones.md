# Roadmap and Milestones

> **Version:** 1.0 · **Status:** Review · **Last Updated:** 2026-12-20 · **Owner:** Lead Senior Project Manager

## Executive Summary
This roadmap summarizes the delivered revision blocks and the currently active vertical slices
(S1–S5, Rev. 59–61), including the verification status (host shell outage → gates UNVERIFIED).

## 1. Delivered Milestones
| Rev | Theme | Key outcomes |
|---|---|---|
| 39–46 | IAM & decoupling | LDAP/RBAC, integration flags, dev/test consolidation (`dev_and_test/`) |
| 49 | Mail simplification | Mailcow removed; Stalwart Mail server (Rev. 51) |
| 53–56 | SaaS foundation | `Sitzsperre`, `Preisregel`, `TreuePunkte`, `Mandant`, `Schicht`, `TagesKPI`, `Prognose` |
| 57–58 | Admin/Management split | shell parity, merged schedule, query cache (`query_cache.php`) |

## 2. Active Cycle (Rev. 59–61) — Slices S1–S5
| Slice | Rev | Scope | Tasks | State |
|---|---|---|---|---|
| S1 | 59 | Sidebar `<aside>` + KI-Leiste slot, unified statistics, receipts preview, page speed | T1.1–T1.9 | ✅ code · 🧪 gates pending |
| S2 | 60A | Standalone Kassensystem (seat map, Bar/Karte, atomic checkout, POS config) | T2.1–T2.8 | ✅ code · 🧪 gates pending |
| S3 | 60B | External SaaS links (`ExternerLink`), `${VAR}` resolution, group gating | T3.1–T3.6 | ✅ code · 🧪 gates pending |
| S4 | 60C | `dev_and_test/credentials/`, control GUI 3 groups, POS sim panel | T4.1–T4.5 | ✅ code · 🧪 gates pending |
| S5 | 61 | POS payment simulator Docker container `cinehaus-pos-simulator` | T5.1–T5.7 | ✅ code · 🧪 gates pending |

Canonical task list: [`06_active_tasks_and_checklist.md`](./06_active_tasks_and_checklist.md).
Implementation record: [`../09_Testing_QA_and_Operations/04_implementation_status_tracker.md`](../09_Testing_QA_and_Operations/04_implementation_status_tracker.md) §14–16.
Slice blueprints: [`../02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md`](../02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md).

## 3. Next Steps (planned)
1. Run the verification gate suite via `bash dev_and_test/tests/verify_rev59_61.sh`.
2. Close runtime smoke tests for S1–S5 (checklist `V-1…V-5` in the external-analysis package).
3. Follow-ups: receipt page-count source, legacy `test_credentials.md` body trim.
4. Backlog (unchanged): M4 reviews, M5 test suite/APIs, webmail, film catalog expansion —
   see the archive (`09_Testing_QA_and_Operations/archive/old requset/`).

## 4. Milestone Gates (DoD)
- Static gates: `code_audit.py` exit 0 · `php_lint_fallback.py kino` 0 findings.
- Dynamic: `quality_gate.sh` green; idempotent schema import; GUI `--self-check`; container health.
- Docs: tracker updated; README truth-synced; no broken relative links.

```mermaid
timeline
    title Rev. 59-61 Milestones
    2026-12-20 : PLAN specs (S1-S4) : ACT S1 : ACT S2-S4 : Rev. 61 container
    pending    : verify_rev59_61.sh : smoke V-1..V-5
```

## Cross-References
- [Project vision](./01_project_vision.md) · [Topic intake](./05_topic_intake_queue.md)
- [External analysis package](../09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/README.md)
