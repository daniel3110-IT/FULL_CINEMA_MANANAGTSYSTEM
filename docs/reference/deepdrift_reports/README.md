# Deepdrift Reports — Organization & Workflow

This folder contains the outputs of the Deepdrift executive-board audits for
**AI_CINEHAUS_Cinemasystem**. Every analysis cycle produces exactly one report folder, named
after the day on which the analysis was executed.

---

## 1. Directory layout

```
docs/reference/deepdrift_reports/
├── README.md                     ← this file (organization & workflow)
├── Report_19122026/              ← one folder per analysis cycle (name = date of the analysis, DDMMYYYY)
│   ├── 00_INDEX_AND_EXECUTIVE_SUMMARY.md
│   ├── 01_GAP_ANALYSIS_MISSING_CHANGES.md
│   ├── 02_SOFTWARE_ARCHITECTURE_AND_BUG_AUDIT.md
│   ├── 03_DEVOPS_INFRA_AND_BUILD_AUDIT.md
│   ├── 04_UI_UX_AND_DESIGN_AUDIT.md
│   ├── 05_MASTER_IMPLEMENTATION_PLAN_PHASES.md
│   ├── 06_COST_AND_WORKFLOW_OPTIMIZATION.md
│   ├── 07_SECURITY_HARDENING_AND_THREAT_MODEL.md
│   ├── 08_QE_TEST_STRATEGY_AND_COVERAGE.md
│   └── 09_FUTURE_ROADMAP_AND_FEATURE_EXPANSION.md
└── Report_<DDMMYYYY>/            ← next cycle: new folder, never reused
```

**Folder naming:** `Report_<DDMMYYYY>` — the trailing number is the date on which
the analysis was carried out. Example: `Report_19122026` = analysis of
19 December 2026.

Related folder (outside this directory): `docs/reference/deepdrift_exports/` —
extended chat exports and cost analyses. It is kept separate so that every
report folder stays within the 10-file limit.

---

## 2. Phase 1 — Analysis / Audit (Deepdrift report cycle)

1. **PLAN MODE** — read-only exploration and audit of the repository.
   Model: **Qwen4 Max** (`qwen/qwen4-max`) — default or High setting.
2. **ACT MODE** — the Markdown report files are written.
   Model: **deepseek-v4.1-flash-1214** (`deepseek/deepseek-v4.1-flash-1214`, default).
3. **Output folder:** a new subfolder `Report_<DDMMYYYY>` inside
   `docs/reference/deepdrift_reports/`, where the date is the day of the analysis.

Rules for a report folder:

- at most **10 `.md` files per cycle** (hard cap so external tools can ingest the folder cleanly);
- **no blind deletion** — existing reports are updated in place and prior findings stay traceable;
- every finding cites an exact `path:line`; runtime items that could not be executed are marked `UNVERIFIED (host gate)`;
- English only, self-contained, structured with headings, tables and checklists — no placeholders.

---

## 2b. 2026-12-24 Deepdrift audit set (flat layout)

Per user directive (approved 2026-12-24), the Deepdrift audit cycle of 2026-12-24 delivers its
6 reports as flat files directly in this folder (cycle total: 10 new `.md` = 4 root system docs +
6 reports, plus 1 export):

- `01_Executive_Summary_Baseline_and_DocSync.md`
- `02_Architecture_and_TechStack_Evaluation.md`
- `03_50_Simulation_Containers_Consolidation_Naming_and_Features.md`
- `04_Bugs_Errors_and_Performance_Optimization.md`
- `05_Detailed_UI_UX_Pages_Simulations_and_Feature_Enhancements.md`
- `06_Testing_Granular_Timeline_and_Action_Plan.md`
- Session export: `../reference/deepdrift_exports/Chat_Export_2026-12-24_Deepdrift_Audit_Rev85.md`
- Root system docs (repo root): `../../SYSTEM_OVERVIEW_AND_SITEMAP.md` ·
  `../../DOCKER_AND_INFRASTRUCTURE.md` · `../../SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md` ·
  `../../INTERFACES_AND_DEPRECATED_AUDIT.md`

The `Report_<DDMMYYYY>/` folder scheme (§1) continues to apply to future cycles.

## 2c. 2026-12-27 Deepdrift audit set (`Report_27122026/`, 8 reports)

Cycle delivered as one folder per §1 (8 `.md` files, within the 10-file cap; every file < 350 lines):

- `Report_27122026/01_Executive_Summary_and_Baseline_Drift.md`
- `Report_27122026/02_Architecture_and_TechStack_Audit.md`
- `Report_27122026/03_Database_and_Persistence_Audit.md`
- `Report_27122026/04_Backend_APIs_and_Domain_Logic_Audit.md`
- `Report_27122026/05_Frontend_UI_Integration_Audit.md`
- `Report_27122026/06_Security_Auth_and_Configuration_Audit.md`
- `Report_27122026/07_Documentation_Drift_Audit.md`
- `Report_27122026/08_Dead_Code_File_Limits_and_Test_Data_Scatter.md`

Measured baseline 2026-12-27: **112** enum routes · **91** tables · **48** CLI entries ·
**31 CSS / 30 JS** · container registry **60** services (v2, rev 87). Docs-only cycle
(no code/compose/schema edits, no deletions, no Git writes).

## 3. Phase 2 — Planning & Implementation (later)

1. The Markdown documents of the current `Report_<DDMMYYYY>/` folder are
   analysed and turned into a detailed phase plan.
2. **PLAN MODE** — model: **`qwen/qwen3.6-plus`** (default).
3. **ACT MODE** — model: **`deepseek/deepseek-v4.1-flash-1214`** (default).
   ACT performs the implementation: code restructuring, code implementation
   and documentation adjustments.
4. The detailed phase planning and implementation artefacts are created in
   **`docs/project/topics/`**.

---

## 4. Model configuration

| Phase | Mode | Model (default) |
|---|---|---|
| Analysis / Audit | PLAN MODE | Qwen4 Max (`qwen/qwen4-max`) — default or High |
| Analysis / Audit | ACT MODE | `deepseek/deepseek-v4.1-flash-1214` |
| Planning & Implementation | PLAN MODE | `qwen/qwen3.6-plus` |
| Planning & Implementation | ACT MODE | `deepseek/deepseek-v4.1-flash-1214` |

---

## 5. Cycles

| Folder | Analysis date | Reports |
|---|---|---:|
| `Report_19122026/` | 19 December 2026 | 10 |
| `Report_24.12.2026/` | 24 December 2026 | 6 (flat set per §2b) |
| `Report_27122026/` | 27 December 2026 | 8 |

---

## 6. Related documentation

- `docs/reference/deepdrift_exports/` — chat export and cost analysis for the 2026-12-19 cycle
- `docs/project/topics/` — project hub for the planning & implementation phase
- `AGENT.md` — operating rules for AI agents
