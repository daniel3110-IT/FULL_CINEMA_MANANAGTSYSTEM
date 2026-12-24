> ⚠️ **Archived snapshot (pre-Rev. 62 hub README, 2026-12-20).** Kept for history; a few links may reference retired files (e.g. `MASTER_PROMPT_QWEN_3_6_PLUS.md`). The current portal is [`../../README.md`](../../README.md).

# 01_project_topics — AI_CINEHAUS_Cinemasystem Project Hub

> **Status:** 🟢 Active · **Project:** AI_CINEHAUS_Cinemasystem (PHP 8.5 · MariaDB 11.4 · Apache `mod_php` · no framework / Composer / bundler)
> **Purpose:** single working hub for open CINEHAUS work — topic intake, requirement drafting, the delta/audit reports and the archive of delivered or retired material (the UI/UX redesign sub-module is archived under `archive/UI_UX_changes_PART1/`).

---

## 1. Project Title & Overview

**AI_CINEHAUS_Cinemasystem — 01_project_topics** is the project hub inside the AI_CINEHAUS_Cinemasystem documentation tree (`docs/`) and the canonical location for everything still in motion:

- **Topic intake** — raw ideas captured in `_New_Topics.md`, turned into standardized `requirement_*.md` files.
- **Requirement lifecycle** — drafting, PLAN-MODE analysis, ACT-MODE implementation, completion reports.
- **UI/UX redesign (archived): [`Redesign_UI_UX`](UI_UX_changes_PART1/README.md)** — the UI/UX redesign initiative (Admin Page → Management Page → general UI/UX); folder archived as `archive/UI_UX_changes_PART1/` (18.12.2026).
- **Audit & delta reporting** — honest code-vs-plan status (delta master report, external audit report).
- **Archive** — delivered / retired material grouped by date + topic.

Rule of thumb: open work lives here, delivered work moves to `archive/` — the folder must never become a graveyard (empty = healthy).

> **Folder history:** the former two-folder split — `docs/00_future_project/` (backlog & drafting) and `docs/01_project_requirements/` (execution) — was consolidated into this folder (`docs/01_project_topics/`). Older documents may still use those paths; treat this folder as their canonical location.

---

## 2. Directory Structure

```text
docs/01_project_topics/
├── README.md                                            # this file (hub overview)
├── _New_Topics.md                                       # numbered topic intake queue ([NEW] → requirement_*.md)
├── Open_New_Topics.md                                   # raw topic note ("Filme erweitern")
├── MASTER_PROMPT_QWEN_3_6_PLUS.md                       # PLAN-mode master prompt (bugs, security, QA, FinOps — Rev. 52)
├── phase_P2_20122026/                                   # Phase P2 (2026-12-20) plan, patch specs, verification report — see its README.md
├── requirement_admin_management_refactoring/             # Rev. 57 Admin/Management refactoring — requirement, plan, act — see its README.md
├── Redesign_UI_UX/                                      # Rev. 58 role-routed workspace (re-separation, merged schedule, caching) — see its README.md
├── IMPLEMENTATION_STATUS.md                             # implementation tracker; §14 = Rev. 59–60 planning audit (Done/Partial/Open)
├── _project-templates/                                  # lifecycle templates + Rev. 59–61 slice blueprints
│   ├── README.md
│   ├── _INDEX.md                                        # slice blueprint index (S1–S5 + ACT prompt)
│   ├── 01_ui_navigation_stats_receipts.md               # S1 / Rev. 59 blueprint
│   ├── 02_kassensystem_pos_and_seat_booking.md          # S2 / Rev. 60A blueprint
│   ├── 02b_pos_payment_simulator_container.md           # S5 / Rev. 61 blueprint (POS simulator Docker container)
│   ├── 03_external_saas_links_and_ldap.md               # S3 / Rev. 60B blueprint
│   ├── 04_dev_test_credentials_and_control_gui.md       # S4 / Rev. 60C blueprint
│   ├── 05_act_mode_prompt_deepseek.md                   # ready-to-paste ACT-MODE prompt (deepseek/deepseek-v4.1-flash-1214)
│   ├── template_requirement.md
│   ├── template_analysis.md
│   ├── template_completion_report.md
│   └── template_project_readme.md
└── archive/                                             # delivered / retired material (overview: Section 8)
    ├── 2026-12_audit-fix-rev39/
    ├── 2026-12_system-blueprints-rev42/
    ├── 2026-12_requirements-rev21-38/
    ├── requirement_infra_upgrade_rev51/
    ├── UI_UX_changes_PART1/                             # archived UI/UX redesign sub-module — see its README.md
    │   ├── README.md
    │   ├── cinehaus_admin_interface_masterprompt.md     # Admin-Interface refactoring + dashboard consolidation prompt (Qwen 3.6 Plus)
    │   ├── UI_UX_SPECIFICATION.md                       # UI/UX spec: tokens, layout, admin shell, a11y (Rev. 48.3)
    │   ├── analysis/                                    # UX audits, effort/cost estimates (initial_analysis.md)
    │   ├── bugs/                                        # UI/UX defects, visual regressions
    │   ├── proposals/                                   # enhancement ideas, design alternatives
    │   ├── chats/                                       # exported AI planning sessions, decision logs, audit/runbook exports
    │   ├── docs/                                        # architecture, wireframes, design tokens
    │   └── closet_finale/                               # finalized master prompts (incl. qwen3_6_plus_*, Cinema_Management_Interface_*) + requirement drafts (admin redesign, M1–M3)
    ├── rcode_capture-code-implementer/
    ├── old requset/                                     # legacy requirement/report exports (index: old requset/README.md)
    └── legacy_notes/
```

---

## 3. Core Documents & Prompts

| Document | Role in the pipeline |
|---|---|
| [`MASTER_PROMPT_QWEN_3_6_PLUS.md`](MASTER_PROMPT_QWEN_3_6_PLUS.md) | **PLAN-mode master prompt** for `qwen/qwen3.6-plus`: produces the phased ACT-Mode execution blueprint (Phases F1–F7) for the 2026-12-18 Deepdrift cycle — bugs `B-1..B-4`, security `S-1..S-7`, code quality `Q-1/Q-2`, UI/UX `UI-1..UI-6`, DevOps runtime gates `DV-1/DV-2`, doc truth-sync `D-1..D-12`. |
| [`archive/UI_UX_changes_PART1/closet_finale/Cinema_Management_Interface_Master_Prompt_Qwen3_6_Plus.md`](UI_UX_changes_PART1/closet_finale/Cinema_Management_Interface_Master_Prompt_Qwen3_6_Plus.md) | **Cinema Admin & Management Interface consolidation master prompt (Qwen 3.6 Plus)** — full-viewport `100vw` × `100vh` shell, design parity between Verwaltungspanel and Management-Interface, sidebar restructuring incl. `Kasse & Verkauf (Coming Soon)`, complete module migration. |
| [`archive/UI_UX_changes_PART1/cinehaus_admin_interface_masterprompt.md`](UI_UX_changes_PART1/cinehaus_admin_interface_masterprompt.md) | **CINEHAUS Admin Interface Refactoring & Consolidation master prompt (Qwen 3.6 Plus)** — global `Management-Interface` → `Admin-Interface` rename, integrated `Kennzahlen (Live)` / `Statistiken` / `Vorführ-Zeitplan` dashboard, bug fixes. |
| [`archive/UI_UX_changes_PART1/closet_finale/qwen3_6_plus_management_interface_master_prompt.md`](UI_UX_changes_PART1/closet_finale/qwen3_6_plus_management_interface_master_prompt.md) | **UI & Navigation Refactoring master prompt (Qwen 3.6 Plus)** — global `Verwaltung` → `Management-Interface` rebrand, standalone `Kasse & Verkauf` window (new browser tab, own layout), codebase audit & cleanup. |
| [`archive/UI_UX_changes_PART1/closet_finale/qwen3_6_plus_master_prompt.md`](UI_UX_changes_PART1/closet_finale/qwen3_6_plus_master_prompt.md) | **UI Refactoring & Navigation Restructuring master prompt (Qwen 3.6 Plus)** — full-viewport layout parity, the 12 operational tabs exclusively in the Management-Interface, Verwaltungspanel cleanup, `Kasse & Verkauf (Coming Soon)` directly below `Verwaltung`. |
| [`archive/UI_UX_changes_PART1/chats/CINEHAUS_Qwen3.6_Plus_Master_Prompt.md`](UI_UX_changes_PART1/chats/CINEHAUS_Qwen3.6_Plus_Master_Prompt.md) | **UI/UX overhaul master prompt** (exported session copy) — full-width Verwaltungspanel layout, Filme/Filmarchiv split, Management-Interface unification, public frontend enhancements. |
| [`archive/UI_UX_changes_PART1/closet_finale/MASTER_PROMPT_REDESIGN_UI_UX.md`](UI_UX_changes_PART1/closet_finale/MASTER_PROMPT_REDESIGN_UI_UX.md) | **Dual-model pipeline prompt** — STAGE 1 PLAN (`qwen/qwen3.6-plus`) → STAGE 2 ACT (`deepseek/deepseek-v4.1-flash-1214`). |
| [`_New_Topics.md`](../../01_Vision_and_Concept/05_topic_intake_queue.md) | Topic intake queue (`[NEW]` → `[PROCESSED]` → `requirement_<name>.md`) **+ §5 technical specification Rev. 59–60**: architecture/sequence Mermaid diagrams, DB schema changes, vertical slices S1–S4. |
| [`Open_New_Topics.md`](../../01_Vision_and_Concept/06_active_tasks_and_checklist.md) | **ACT-MODE task checklist Rev. 59–60** — prioritised atomic tasks T1.1–T4.5 with acceptance criteria and verification commands for `deepseek/deepseek-v4.1-flash-1214`. (Legacy raw "Filme erweitern" note preserved in the appendix → `archive/old requset/requirement_film_catalog_expansion.md`.) |
| [`IMPLEMENTATION_STATUS.md`](../04_implementation_status_tracker.md) | Implementation tracker (Rev. 53–58) + **§14 planning audit Rev. 59–60** (Done / Partial / Open per requirement, exact file paths). |
| [`_project-templates/_INDEX.md`](../../02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md) | Slice blueprint index S1–S4 + `05_act_mode_prompt_deepseek.md` handover prompt. |
| [`archive/old requset/REQUIREMENTS_MEDIA_AND_SEED_DATA.md`](old%20requset/REQUIREMENTS_MEDIA_AND_SEED_DATA.md) | Media reorganization, AI posters, seed architecture (+ master prompt). |
| [`archive/old requset/00_DELTA_MASTER_BERICHT_KOMPLETT.md`](old%20requset/00_DELTA_MASTER_BERICHT_KOMPLETT.md) | Delta master report (17.12.2026): honest code-vs-plan status, 35 open points. |
| [`archive/old requset/EXTERNAL_AUDIT_REPORT.md`](old%20requset/EXTERNAL_AUDIT_REPORT.md) | External audit report (Rev. 49): neutral overall report + requirement mapping. |

### Model pipeline (reference)

- **PLAN MODE:** `qwen/qwen3.6-plus` — architecture, blueprint, atomic execution packets.
- **ACT MODE:** `deepseek/deepseek-v4.1-flash-1214` — implementation, QA, docs.
- **Local-first default:** LM Studio (`Qwen3-Coder-30B-A3B`, `Qwen3.6-35B-A3B`, …) per `docs/PIPELINE_SPEC.md`.
- **Frontier / escalation models** require explicit owner approval (FinOps guardrails, Rev. 52).

---

## 4. Subdirectories

| Subdirectory | Entry point | Scope | Status |
|---|---|---|---|
| **archive/UI_UX_changes_PART1** | [`./archive/UI_UX_changes_PART1/README.md`](UI_UX_changes_PART1/README.md) | UI/UX redesign (archived sub-module): Admin Page (Verwaltung) → Management Page → general UI/UX | 🗄️ ARCHIVE — Rev. 48 presentation pass |
| **_project-templates** | [`./_project-templates/_INDEX.md`](../../02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md) | Requirement lifecycle templates (requirement · analysis · completion report · project README) **+ Rev. 59–60 slice blueprints S1–S4 and the ACT-MODE prompt** | 🟢 ACTIVE |
| **requirement_admin_management_refactoring** | [`./requirement_admin_management_refactoring/README.md`](requirement_admin_management_refactoring/README.md) | Rev. 57: Admin/Management interface refactoring, full-width layout, news split-screen, performance | 🟢 ACTIVE — Rev. 57 implemented |
| **Redesign_UI_UX** | [`./Redesign_UI_UX/README.md`](Redesign_UI_UX/README.md) | Rev. 58: role-routed re-separation (system/HR → Admin), Container-Status deprecation, API-Ansicht redesign, Reservierungen filter, merged Kinoplan+Zeitplan, query cache | 🟢 ACTIVE — Rev. 58 implemented |
| **archive** | [`archive/old requset/README.md`](old%20requset/README.md) | Delivered / retired material grouped by date + topic (folder overview: [Section 8](#8-archive)) | 🗄️ ARCHIVE |

---

## 5. Standard Workflow / Getting Started

### Requirement lifecycle

1. **Capture** — add a numbered `[NEW]` line to `_New_Topics.md`.
2. **Draft** — create `requirement_<name>.md` using `_project-templates/template_requirement.md` (canonical: `docs/00_PROJECT_TEMPLATES/01_template_requirement.md`).
3. **PLAN MODE (before any code)** — write the analysis & implementation plan (`template_analysis.md` → canonical `03_template_analysis.md`).
4. **ACT MODE** — implement the approved plan; write `completion_report.md` (`template_completion_report.md` → canonical `04_template_completion_report.md`); sync `/docs`.
5. **Close** — update the requirement status; delivered material moves to `archive/`.

### Requirement sub-folder layout (active execution)

```text
requirement_<name>/
├── requirement_<name>.md
├── plan.md                    (PLAN MODE artefact)
├── act.md                     (ACT MODE notes / completion report)
├── analysis/                  UX audits, effort / cost estimates
├── bugs/ · proposals/ · chats/
└── docs/                      architecture, wireframes, design tokens
```

### How AI agents interact

- Read this `README.md`, the sub-module README and the master prompt before generating anything.
- Follow the **PLAN → ACT** mode split and the model assignments in the master prompts.
- Respect the FinOps guardrails and host-gate rule: never claim a runtime check ran when the host lacks the binary — mark it `UNVERIFIED (host gate: <command>)`.

---

## 6. Status & Next Steps

### ✅ Completed in Rev. 51 (this sprint)

| File | Topic | Status |
|---|---|---|
| [`archive/requirement_infra_upgrade_rev51/`](requirement_infra_upgrade_rev51/requirement_infra_upgrade_rev51.md) | Infrastructure upgrade: Stalwart ports >8000, Nextcloud 30.x, coturn removal, 7-warning hardening, Redis, zero-touch hooks (mail · richdocuments · deck) | **DONE** |
| [`archive/old requset/requirement_stalwart_mail_server.md`](old%20requset/requirement_stalwart_mail_server.md) | Stalwart mail server | **DONE** — live; ports 8025/8465/8587/8993; Nextcloud SMTP wired |
| [`archive/old requset/requirement_mailcow_evaluation.md`](old%20requset/requirement_mailcow_evaluation.md) | Mailcow evaluation | **DONE (Rev. 49)** — Mailcow removed |

### 🔧 Still open (genuinely missing — code-verified)

| File | Topic | State |
|---|---|---|
| [`archive/old requset/requirement_m4_ratings_reviews.md`](old%20requset/requirement_m4_ratings_reviews.md) | M4 — Movie ratings & reviews | open (backlog) |
| [`archive/old requset/requirement_m5_testing_external_apis.md`](old%20requset/requirement_m5_testing_external_apis.md) | M5 — Extended test suite & external metadata APIs | open (backlog) |
| [`archive/old requset/requirement_codebase_internationalization.md`](old%20requset/requirement_codebase_internationalization.md) | Codebase & repository i18n | open (backlog) |
| [`archive/old requset/requirement_dev_test_consolidation.md`](old%20requset/requirement_dev_test_consolidation.md) | Dev/test consolidation & cleanup | open (backlog) |
| [`archive/old requset/requirement_identity_ldap_audit.md`](old%20requset/requirement_identity_ldap_audit.md) | Identity & LDAP audit | open (backlog) |
| [`archive/old requset/requirement_webmail_client_integration.md`](old%20requset/requirement_webmail_client_integration.md) | Webmail / client integration | open (backlog) |
| [`archive/old requset/requirement_film_catalog_expansion.md`](old%20requset/requirement_film_catalog_expansion.md) | Film catalog expansion | open (backlog) |
| [`archive/old requset/REQUIREMENTS_MEDIA_AND_SEED_DATA.md`](old%20requset/REQUIREMENTS_MEDIA_AND_SEED_DATA.md) | Media reorganization, AI posters, seeds | open (backlog) |

### Follow-ups from Rev. 51 (not blocking)

- Nextcloud **cron sidecar** / host cron (background jobs must run via cron, not AJAX).
- Reverse-proxy **TLS termination** for real HTTPS (dev is loopback HTTP).

### Milestone checklist (next steps)

- [x] Rev. 57 Admin/Management Interface Refactoring (`requirement_admin_management_refactoring/`) — code audit exit 0; `php -l` UNVERIFIED (host gate) · fallback lint `php_lint_fallback.py` 0 findings
- [x] Rev. 58 Admin/Management Re-Separation & UI/UX Enhancements (`Redesign_UI_UX/`) — code audit exit 0; fallback PHP lint 0 findings
- [ ] Rev. 59 — W1: `<aside>` sidebar + KI-Leiste slot, collapsible panels, unified statistics, receipts preview, page speed (`_project-templates/01_ui_navigation_stats_receipts.md`, tasks T1.1–T1.9)
- [ ] Rev. 60A — W2: standalone Kassensystem with seat locking + Bar/Karte simulation (`_project-templates/02_kassensystem_pos_and_seat_booking.md`, tasks T2.1–T2.8)
- [ ] Rev. 60B — W3: external SaaS links + LDAP gating (`_project-templates/03_external_saas_links_and_ldap.md`, tasks T3.1–T3.6)
- [ ] Rev. 60C — W4: Dev/Test credentials separation + control GUI 3 groups + POS simulator (`_project-templates/04_dev_test_credentials_and_control_gui.md`, tasks T4.1–T4.5)
- [ ] Execute Deepdrift Cycle 2026-12-18 blueprint (`MASTER_PROMPT_QWEN_3_6_PLUS.md` → Phases F1–F7)
- [ ] Close UI/UX redesign presentation pass (Rev. 48 → Rev. 49+) and flip `Redesign_UI_UX` to DONE
- [ ] Add Nextcloud cron sidecar / host cron for background jobs
- [ ] Reverse-proxy TLS termination for real HTTPS
- [ ] Move delivered requirements to `archive/` — keep this folder healthy

---

## 7. Rules & Documentation Standards

### Rules

- Only requirements that are **not yet implemented** live here as drafts — the folder must not become a graveyard. Empty = healthy.
- Delivered requirements and completed programmes move to `archive/`.
- Naming: `requirement_<topic>.md` (snake_case English); style: `docs/guidelines/GUIDELINES.md`.
- Templates: `_project-templates/` (local mirror) or `docs/00_PROJECT_TEMPLATES/` (canonical).

### Documentation standards

1. **English only** — all documentation, prompts, READMEs and comments are written in English. German is reserved for user-facing UI labels (e.g. `Verwaltung`, `Kasse & Verkauf (Coming Soon)`).
2. **Every subfolder gets a README** — a new subdirectory must ship its own `README.md` in the same change that creates it, describing purpose, contents and entry points.
3. **Model / version tag in prompt filenames** — prompt files carry the target model and version, e.g. `*_Qwen3_6_Plus.md` or `MASTER_PROMPT_QWEN_3_6_PLUS.md`.
4. **Relative links only** — link to sibling documents with relative paths (`./archive/UI_UX_changes_PART1/README.md`, `../README.md`); percent-encode paths containing spaces (`archive/old%20requset/`).
5. **Truth-sync** — the structure tree and every file link in this README must match the folder on disk; update the README in the same change as any file move or rename.

---

## 8. Archive

Delivered / retired material — grouped by date + topic. Legacy exports in `old requset/` are indexed by [`archive/old requset/README.md`](old%20requset/README.md).

| Sub-folder | Content |
|---|---|
| `2026-12_audit-fix-rev39/` | Enterprise audit-fix programme (Rev. 39): audit plan, cost calculation, project management plan |
| `2026-12_system-blueprints-rev42/` | Rev. 42 system architecture blueprints (00–09) + original dev-stack problem statement |
| `2026-12_requirements-rev21-38/` | Delivered requirements rev 21–38 (client order, i18n/news, payment, membership, …) |
| `requirement_infra_upgrade_rev51/` | Rev. 51 infrastructure upgrade (Stalwart, Nextcloud, coturn, hardening) — requirement, plan, act, completion report |
| `rcode_capture-code-implementer/` | 12/2026 planning workspace (audit, plan, doku, batches, phases) |
| `old requset/` | Legacy requirement drafts and reports (delta master report, audit report, open backlogs) |
| `legacy_notes/` | Superseded legacy documents (former `00_future_project` README) |

---

## 9. ⚠️ Strict Security Rule — No Git Actions by AI

> The AI agent must **never** run repository-mutating Git commands — no
> `git add`, `git commit`, `git push`, `git pull`, `git merge`, `git branch`,
> `git reset`, `git checkout`, `git stash`, or `gh`. All Git and GitHub
> operations are performed **manually by the user** for security reasons.
> At most, read-only inspection (`git status`) is allowed. The same rule applies
> in `AGENT.md` and across every template in `_project-templates/` and
> `docs/00_PROJECT_TEMPLATES/`.

---

## 10. Implementation Status Overview

| Workstream | Requirement | Implementation record | Status |
|---|---|---|---|
| Admin & Management Page Redesign | [`requirement_admin_management_redesign.md`](UI_UX_changes_PART1/closet_finale/requirement_admin_management_redesign.md) | [`act.md`](UI_UX_changes_PART1/closet_finale/requirement_admin_management_redesign/act.md) | 🟢 Rev. 48.3 pass implemented — runtime gates UNVERIFIED |
| M2 — UI/UX Redesign | [`requirement_m2_ui_ux_redesign.md`](UI_UX_changes_PART1/closet_finale/requirement_m2_ui_ux_redesign.md) | [`act.md`](UI_UX_changes_PART1/closet_finale/requirement_m2_ui_ux_redesign/act.md) | 🟢 Rev. 48 pass implemented — smoke/diff gates pending |
| M3 — Design System & Branding | [`requirement_m3_design_system_branding.md`](UI_UX_changes_PART1/closet_finale/requirement_m3_design_system_branding.md) | [`act.md`](UI_UX_changes_PART1/closet_finale/requirement_m3_design_system_branding/act.md) | 🟡 Partial — tokens landed, catalogue open |
| M1 — Photo Gallery | [`requirement_m1_photo_gallery.md`](UI_UX_changes_PART1/closet_finale/requirement_m1_photo_gallery.md) | — | ✅ Implemented (Rev. 48) |
| Admin/Management Interface Refactoring (Rev. 57) | [`requirement_admin_management_refactoring.md`](requirement_admin_management_refactoring/requirement_admin_management_refactoring.md) | [`act.md`](requirement_admin_management_refactoring/act.md) | 🟢 Implemented — code_audit exit 0; fallback PHP lint 0 findings; `php -l` UNVERIFIED (host gate) |
| Admin/Management Re-Separation & UI/UX (Rev. 58) | [`requirement_rev58_admin_mgmt_separation.md`](Redesign_UI_UX/requirement_rev58_admin_mgmt_separation.md) | [`completion_report_rev58.md`](Redesign_UI_UX/completion_report_rev58.md) | 🟢 Implemented — code_audit exit 0; fallback PHP lint 0 findings; `php -l` UNVERIFIED (host gate) |

Full gate matrix: [`archive/UI_UX_changes_PART1/README.md` §10](UI_UX_changes_PART1/README.md#10-implementation-status-matrix).

> **Rev. 48.10 (18.12.2026):** `Vorführ-Zeitplan` nicht mehr auf der Management-Interface-Hauptseite – eigene Seite (`admin_timeline`), in der Sidebar unter **Programmierung** einsortiert (statt `Auswertung`); `Saal-Auslastung (heute, in %)` bleibt bei den Statistiken. Siehe [`act.md`](UI_UX_changes_PART1/closet_finale/requirement_admin_management_redesign/act.md).
>
> **Rev. 48.9 (18.12.2026):** `Kennzahlen (Live)`, `Statistiken` und `Vorführ-Zeitplan` vom Admin-Interface ins **Management-Interface** migriert (`views/management.php` + `controllers/management.php`); gemeinsame SQL/SVG-Helfer in `kino/includes/statistics_lib.php`; `admin_panel` zeigt nur noch Navigation + Schnellsuche + Schnellzugriff. Siehe [`act.md`](UI_UX_changes_PART1/closet_finale/requirement_admin_management_redesign/act.md).
>
> **Rev. 48.8 (18.12.2026):** two interfaces, two names — `admin_panel` (KPIs + Statistiken + Vorführ-Zeitplan) stays **Admin-Interface**; `management` (`views/management.php`, Meine Rechte / Aufgaben / Bereiche) is the **Management-Interface** again (breadcrumb, `<h1>`, `<title>`, header dropdown, `admin_pos` back-link, `admin_api_view` button). See [`act.md`](UI_UX_changes_PART1/closet_finale/requirement_admin_management_redesign/act.md).
>
> **Rev. 48.7 (18.12.2026):** `cinehaus_admin_interface_masterprompt.md` implemented — global rename `Management-Interface` → `Admin-Interface` (DE) / `Admin Interface` (EN); dashboard integrates `Kennzahlen (Live)`, `Statistiken`, `Vorführ-Zeitplan`; bug fixes (breadcrumb, `mgmt` badge, quick search, sidebar scrollbar, route aliases). See [`act.md`](UI_UX_changes_PART1/closet_finale/requirement_admin_management_redesign/act.md).
>
> **Rev. 48.6 (18.12.2026):** `qwen3_6_plus_management_interface_master_prompt.md` implemented — global `Verwaltung` → `Management-Interface` rebrand (titles, headings, breadcrumbs, i18n), standalone `Kasse & Verkauf` window in a new browser tab (no sidebar shell; KPIs + Auswertung/Statistik until the POS modules are built). See [`act.md`](UI_UX_changes_PART1/closet_finale/requirement_admin_management_redesign/act.md).
>
> **Rev. 48.5 (18.12.2026):** `qwen3_6_plus_master_prompt.md` implemented — the 12 operational tabs live exclusively in the Management-Interface (`kino/includes/management_nav.php`), the Verwaltungspanel keeps the retained scope (`kino/includes/admin_nav.php` trimmed), and `Kasse & Verkauf (Coming Soon)` sits directly below `Verwaltung` in the sidebar. See [`act.md`](UI_UX_changes_PART1/closet_finale/requirement_admin_management_redesign/act.md).


## External audit package (Rev. 56)

Directory: `external_audit_2026-12-20/`

| File | Purpose |
|---|---|
| `external_audit_2026-12-20/EXTERNAL_AUDIT_HANDOFF.md` | Audit entry point: scope, inventory, audit path, limitations |
| `external_audit_2026-12-20/CODE_METRICS_2026-12-20.md` | Measured metrics: 258 PHP files / 30 206 lines / 62 routes / 46 tables |
| `external_audit_2026-12-20/SECURITY_POSTURE.md` | Controls, findings register S-1..S-8, hardening Rev. 53-56 |
| `external_audit_2026-12-20/VERIFICATION_EVIDENCE.md` | Captured gate/test results per revision |
| `external_audit_2026-12-20/CHAT_EXPORT_REV53-56.md` | Summarised AI-assisted development transcript (Rev. 53-56) |
| `external_audit_2026-12-20/FEATURE_MATRIX_REV56.md` | Feature status matrix after Rev. 56 |

### External analysis package (Rev. 59–61, 20.12.2026)

Directory: `external_analysis_2026-12-20_rev59-61/` (10 files, incl. chat export) — entry point
[`external_analysis_2026-12-20_rev59-61/README.md`](../external_analysis_2026-12-20_rev59-61/README.md).
Contents: handoff, feature matrix S1–S5, architecture delta, security posture, verification
evidence (all gates UNVERIFIED — shell outage), open items & risks, POS simulator contract,
chat export, code metrics.

---

## 11. Rev. 59–60 — Active Workstreams, Role Map & Reading Order (planned 20.12.2026)

### 11.1 Active workstreams

| Slice | Rev. | Workstream | Blueprint | Tasks | Status |
|---|---|---|---|---|---|
| S1 | 59 | W1 — navigation `<aside>` + KI-Leiste slot, collapsible panels, management header cleanup, unified statistics, receipts preview, page speed | [`01_ui_navigation_stats_receipts.md`](../../02_Architecture_and_SystemDesign/slice_blueprints/01_ui_navigation_stats_receipts.md) | T1.1–T1.9 | 🟡 planned (PLAN artefacts complete) |
| S2 | 60A | W2 — standalone **Kassensystem**: muted palette, seat map + `Sitzsperre`, Bar/Karte simulation, atomic checkout, Kasse role | [`02_kassensystem_pos_and_seat_booking.md`](../../02_Architecture_and_SystemDesign/slice_blueprints/02_kassensystem_pos_and_seat_booking.md) | T2.1–T2.8 | 🟡 planned |
| S3 | 60B | W3 — external SaaS links (`ExternerLink`), admin CRUD + management page, `${ENV}` resolution, LDAP gating | [`03_external_saas_links_and_ldap.md`](../../02_Architecture_and_SystemDesign/slice_blueprints/03_external_saas_links_and_ldap.md) | T3.1–T3.6 | 🟡 planned |
| S4 | 60C | W4 — Dev/Test credentials separation (`dev_and_test/credentials/`), control GUI 3-group layout + POS simulator, zero-error startup | [`04_dev_test_credentials_and_control_gui.md`](../../02_Architecture_and_SystemDesign/slice_blueprints/04_dev_test_credentials_and_control_gui.md) | T4.1–T4.5 | 🟡 planned |
| S5 | 61 | W5 — dedicated POS payment simulator container `cinehaus-pos-simulator` (Bar & Karte HTTP/JSON API, PHP gateway, Admin test panel, GUI Sim controls) | [`02b_pos_payment_simulator_container.md`](../../02_Architecture_and_SystemDesign/slice_blueprints/02b_pos_payment_simulator_container.md) | T5.1–T5.7 | ✅ code in place — gates UNVERIFIED |

Spec: [`_New_Topics.md`](../../01_Vision_and_Concept/05_topic_intake_queue.md) §5 · Checklist: [`Open_New_Topics.md`](../../01_Vision_and_Concept/06_active_tasks_and_checklist.md) ·
Audit: [`IMPLEMENTATION_STATUS.md`](../04_implementation_status_tracker.md) §14 · Index: [`_project-templates/_INDEX.md`](../../02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md).

### 11.2 Role map (dynamic routing — only the active subset)

| Role (template roster) | Responsibility in this cycle |
|---|---|
| Discovery & Domain Analyst | POS state machine, invariants, edge-case matrix (slice 02 §2) |
| System / Software Architect | boundaries: core app ↔ standalone POS ↔ external SaaS links ↔ LDAP gate (§5.0) |
| Database Architect | new tables + indexes + transaction ordering (`Kassen*`, `ExternerLink`, §5.2.3/§5.3.2) |
| Senior Principal Infrastructure Architect | env-agnostic external URLs, Dev/Test vs Production boundary (§5.3, slice 03) |
| Backend Developer | server-side truth (seat availability, pricing, payment state), RBAC, fragment cache |
| Frontend Developer | sidebar layout, collapsible panels, live receipt preview — no business logic in the browser |
| SRE / DevOps + System & Scripting Specialist | 3-group control GUI layout, POS simulator file toggles, zero-error startup, rollback-safe scripts |
| Senior UI/UX Designer | left nav + KI slot, unified statistics, eye-friendly muted Kassensystem interface |
| Security & Hardening Auditor | credential separation, secret hygiene, `Kasse` role, LDAP-group gating |
| QA / Verification Engineer | test matrices: seat locking, Bar/Karte simulation, zero-error Dev/Test startup (gates in checklist) |
| Technical Writer / Documentation Lead | this README, `IMPLEMENTATION_STATUS.md`, `_New_Topics.md`, `Open_New_Topics.md`, `_project-templates/` |
| FinOps Controller | 85/12/3 split, grep-first + line-range reads, no frontier escalation |
| Project / Product Manager | slice ordering S1 → S2 → S3 → S4, dependency contracts (§5.5) |

### 11.3 Reading order for this cycle

1. [`IMPLEMENTATION_STATUS.md`](../04_implementation_status_tracker.md) §14 — audit baseline (Done / Partial / Open).
2. [`_New_Topics.md`](../../01_Vision_and_Concept/05_topic_intake_queue.md) §5 — technical specification, Mermaid diagrams, DDL, slices.
3. [`Open_New_Topics.md`](../../01_Vision_and_Concept/06_active_tasks_and_checklist.md) — ACT-MODE task checklist with gates.
4. [`_project-templates/_INDEX.md`](../../02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md) → the slice blueprint being executed.
5. [`_project-templates/05_act_mode_prompt_deepseek.md`](../../02_Architecture_and_SystemDesign/slice_blueprints/05_act_mode_prompt_deepseek.md) — handover prompt.

### 11.4 Handover

- ACT executes with `deepseek/deepseek-v4.1-flash-1214` using the ready-to-paste prompt.
- Human-in-the-loop gate: new external dependencies, production URLs or model escalations need
  human confirmation — none proposed in this cycle.
- Production remains AI-free; changes ship only via checksummed handover packages (`dev_and_test/` excluded).

