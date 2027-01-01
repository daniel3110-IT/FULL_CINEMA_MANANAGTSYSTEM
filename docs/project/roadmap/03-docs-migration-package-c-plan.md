# Package C — Documentation Migration Plan (detailed)

> **Status: plan only (2027-01-01). Nothing in this package is executed yet.**
> Execute in ACT mode after approval. Summary: [`03-docs-migration.md`](03-docs-migration.md) ·
> Roadmap: [`README.md`](README.md) · rules: [`01-conventions.md`](01-conventions.md).
> The appendix lists the 9 open decisions and the code-side 350-line checks — both are
> **plan only** here; no code or settings are changed by this package.

## 1. Goal

Move finished waves out of the active hub, move two superseded SaaS documents to the archive,
remove five replaced files and repair every reference.

Result:

- `docs/` link check: 0 broken relative links outside the frozen `docs/toolbox/` and
  `docs/templates/` folders.
- `docs/project/topics/00_OPEN_TOPICS/` holds active or unfinished waves only
  (`Rev83_Unified_Luxury` stays; its slice plan still has open parts).
- `docs/templates/` stays untouched.

Simulation on the current tree (2027-01-01): **11 relative links** break without edits; all are
listed in section 5. Sibling links inside a moved folder stay valid.

## 2. What moves and what goes

| Old path | Action | New path |
|---|---|---|
| `docs/project/topics/00_OPEN_TOPICS/Rev84_CineHouse_Expansion/` (2 files) | move | `docs/completed/waves/Rev84_CineHouse_Expansion/` |
| `docs/project/topics/00_OPEN_TOPICS/Rev85_ContainerControl_Standalone/` (4 files) | move | `docs/completed/waves/Rev85_ContainerControl_Standalone/` |
| `docs/project/topics/00_OPEN_TOPICS/Rev86_ContainerControl_Rust/` (3 files) | move | `docs/completed/waves/Rev86_ContainerControl_Rust/` |
| `docs/project/topics/00_OPEN_TOPICS/Rev88_Gastronomy_Dolibarr/` (2 files) | move | `docs/completed/waves/Rev88_Gastronomy_Dolibarr/` |
| `docs/project/topics/00_OPEN_TOPICS/Rev89_Service_Renaming_UI_Refactoring/` (3 files) | move | `docs/completed/waves/Rev89_Service_Renaming_UI_Refactoring/` |
| `docs/project/topics/01_Vision_and_Concept/02_saas_business_model.md` | move | `docs/archive/superseded/02_saas_business_model.md` |
| `docs/reference/status_history/future_saas_cinema_website.md` | move | `docs/archive/superseded/future_saas_cinema_website.md` |
| `docs/project/topics/03_Database_and_DataModels/03_tenant_isolation_and_indexing.md` | remove | replaced by `03_indexing_and_schema_rules.md` |
| `docs/architecture/guidelines/CODING_GUIDELINES.md` | remove | `docs/architecture/coding-guidelines.md` |
| `docs/architecture/guidelines/ARCHITECTURE.md` | remove | `docs/architecture/high-level-architecture.md` |
| `docs/architecture/guidelines/GUIDELINES.md` | remove after step 2b | `docs/architecture/agent-routing.md` |
| `docs/architecture/adr/00_INDEX.md` | remove after step 2c | `docs/architecture/adr/README.md` |

Expected result: 14 files in `docs/completed/waves/`, 2 files in `docs/archive/superseded/`,
5 files removed.

## 3. Step 0 — Backup and safety

```bash
cd '/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/FULL_CINEMA_MANANAGTSYSTEM'
tar czf /tmp/docs_backup_pkgC.tgz docs AGENT.md AGENTS.md README.md dev_and_test/tests dev_and_test/credentials
tar tzf /tmp/docs_backup_pkgC.tgz | wc -l     # expect thousands of files, non-zero
```

- A human commits or stashes `docs/` before the move. AI runs no Git write commands.
- A copy of the 12 files/folders as loose files is in `/tmp/docs_backup_pkgC/` (temporary).

## 4. Step 1 — Moves and removals

```bash
mkdir -p docs/completed/waves docs/archive/superseded
mv docs/project/topics/00_OPEN_TOPICS/Rev84_CineHouse_Expansion docs/completed/waves/
mv docs/project/topics/00_OPEN_TOPICS/Rev85_ContainerControl_Standalone docs/completed/waves/
mv docs/project/topics/00_OPEN_TOPICS/Rev86_ContainerControl_Rust docs/completed/waves/
mv docs/project/topics/00_OPEN_TOPICS/Rev88_Gastronomy_Dolibarr docs/completed/waves/
mv docs/project/topics/00_OPEN_TOPICS/Rev89_Service_Renaming_UI_Refactoring docs/completed/waves/
mv docs/project/topics/01_Vision_and_Concept/02_saas_business_model.md docs/archive/superseded/
mv docs/reference/status_history/future_saas_cinema_website.md docs/archive/superseded/
rm docs/project/topics/03_Database_and_DataModels/03_tenant_isolation_and_indexing.md
rm docs/architecture/guidelines/CODING_GUIDELINES.md
rm docs/architecture/guidelines/ARCHITECTURE.md
rm docs/architecture/adr/00_INDEX.md
# GUIDELINES.md only after step 2b is done:
rm docs/architecture/guidelines/GUIDELINES.md
```

## 5. Step 2 — Reference edits (same change as the move)

### 2a. Removed guideline copies (old → canonical)

| File (line ≈) | Change |
|---|---|
| `README.md:115` | `docs/architecture/guidelines/CODING_GUIDELINES.md` → `docs/architecture/coding-guidelines.md` |
| `docs/architecture/README.md:14-16` | Source column: drop the three `guidelines/…` entries; write "canonical" |
| `docs/architecture/high-level-architecture.md:4` | "updated from `guidelines/ARCHITECTURE.md`" → "supersedes the Rev. 39 copy (removed 2027-01-01)" |
| `docs/architecture/code-style-guide.md:4` | link target → `coding-guidelines.md` |
| `docs/architecture/coding-guidelines.md:8` | "Moved here 2026-12-28 from …" → "Canonical since 2026-12-28; frozen copy in `guidelines/` removed 2027-01-01" |
| `docs/architecture/guidelines/CODE_GUIDELINES.md:5` | link → `../coding-guidelines.md` |
| `docs/architecture/guidelines/LANGUAGE_AND_RBAC_GOVERNANCE.md:4` | link → `../coding-guidelines.md` |
| `docs/architecture/guidelines/SECURITY_AUDIT.md:4` | link → `../coding-guidelines.md` |
| `docs/architecture/guidelines/TESTING_AND_QA.md:4` | link → `../coding-guidelines.md` |
| `docs/project/topics/README.md:121` | `guidelines/GUIDELINES.md` → `docs/architecture/agent-routing.md` |
| `…/slice_blueprints/README.md:26` | `guidelines/GUIDELINES.md §4` → `docs/architecture/agent-routing.md` §4 (new) |
| `…/slice_blueprints/template_requirement.md:7` | same target; line 31 `CODING_GUIDELINES.md` → `coding-guidelines.md` |
| `…/slice_blueprints/05_act_mode_prompt_deepseek.md:18` | → `coding-guidelines.md` + `agent-routing.md` |
| `docs/reference/status_history/current_state.md:99` | `../guidelines/GUIDELINES.md` → `agent-routing.md` |
| `docs/project/topics/09_Testing_QA_and_Operations/archive/SUMMARY.md:14` | `../../../../architecture/guidelines/ARCHITECTURE.md` → `../../../../architecture/high-level-architecture.md` |
| `AGENT.md:4,5,6,25,132` | drop "(frozen copy: `guidelines/…`)"; point only to `agent-routing.md`, `coding-guidelines.md`, `high-level-architecture.md` |
| `AGENTS.md:15,172` | same: drop "(frozen copy: …)" |
| `docs/reference/workflows/00-handoff-snapshot.md:78`, `docs/project/topics/BUG_FIX_LOG.md:9`, `docs/reference/DOCS_REPORT.md:40` | historical mentions; optional, leave or add "(removed 2027-01-01)" |

### 2b. Copy GUIDELINES.md §4 into `docs/architecture/agent-routing.md` before removal

Insert as new section 4 (the current sections 4–7 move to 5–8):

```text
## 4. Document structure template

# <Title> (Rev. N)
> **Status:** implemented|planned · **Source of truth for:** <scope> · <date>
## 1. <Topic>     ← tables and bullets, not prose

Rules: one H1 · paragraphs ≤ 3 lines · a table beats prose · one topic = one file (link the
rest) · every number is dated · no changelog inside a reference doc.
```

### 2c. Merge `docs/architecture/adr/00_INDEX.md` into `docs/architecture/adr/README.md`

Add under "Known ADR records" the eight rows from `00_INDEX.md`
(ADR-Rev84-01 palette · 02 halls · 03 membership · 04 tech prefix · 05 AI endpoint ·
06 record mode · 07 route aliases · 08 DATEV) with links to the files in the same folder, plus
`ADR-Rev86-01-native-rust-containercontrol-gui.md`. Then remove `00_INDEX.md`.

### 2d. Moved SaaS documents

| File | Change |
|---|---|
| `docs/project/topics/README.md:30` | link → `../../archive/superseded/02_saas_business_model.md` |
| `docs/project/topics/01_Vision_and_Concept/03_user_personas_and_roles.md:62` | link target `02_saas_business_model.md` → `../../archive/superseded/02_saas_business_model.md`; link text add "(archived)" |
| `docs/archive/superseded/02_saas_business_model.md` | top banner "Superseded — kept as history (moved 2027-01-01)". Own links after the move: line 26 (`../03_Database_and_DataModels/03_tenant_isolation_and_indexing.md`) → plain text (target removed); line 56 (`01_project_vision.md`, `03_user_personas_and_roles.md`) → `../project/topics/01_Vision_and_Concept/…`; line 58 → `../project/topics/07_Cinema_Domain_and_Features/01_ticketing_and_seat_engine.md` |
| `docs/archive/superseded/future_saas_cinema_website.md` | same banner (no relative links found) |
| `docs/archive/README.md` | one sentence: two superseded documents are kept in full under `superseded/` (exception to "summaries only") |
| `dev_and_test/tests/test_phase6_features_static.py:107` | `src("docs/04_status_and_history/future_saas_cinema_website.md")` → `src("docs/archive/superseded/future_saas_cinema_website.md")` |

### 2e. Moved waves → `docs/completed/waves/`

| File (line ≈) | Change |
|---|---|
| `docs/project/topics/README.md:155-157` | Rev86 links → `../../completed/waves/Rev86_ContainerControl_Rust/…` |
| `docs/project/topics/README.md:170-173` | Rev85 links → `../../completed/waves/Rev85_ContainerControl_Standalone/…` |
| `docs/project/topics/OPEN_TOPICS_STATUS.md:23` | link → `../../completed/waves/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md`; lines 31, 32, 34 path text → `docs/completed/waves/…` |
| `docs/project/topics/08_DevOps_Security_and_Deployment/04_service_naming_and_sso_architecture.md:4` | link → `../../../completed/waves/Rev89_Service_Renaming_UI_Refactoring/00_EXECUTION_PLAN.md` |
| `…/08_DevOps_Security_and_Deployment/01_infrastructure_and_containers.md:38` | `00_OPEN_TOPICS/Rev86_ContainerControl_Rust/` → `docs/completed/waves/Rev86_ContainerControl_Rust/` |
| `…/00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration/09_HANDOFF_CHECKLIST.md:65` | `../Rev85_ContainerControl_Standalone/03_completion_report.md` → `../../../../completed/waves/Rev85_ContainerControl_Standalone/03_completion_report.md` |
| `…/Rev85_CineHaus_IAM_i18n_Integration/01_AUDIT_AND_GAP.md:83` | folder list text (optional) |
| `docs/completed/waves/Rev89_Service_Renaming_UI_Refactoring/00_EXECUTION_PLAN.md:18` | internal link after move → `../../../project/topics/08_DevOps_Security_and_Deployment/04_service_naming_and_sso_architecture.md` |
| `…/00_OPEN_TOPICS/Rev83_Unified_Luxury/{08_COMPLETION_STATUS.md:120, 04_SLICE_PLAN.md:91, 01_AUDIT_REPORT.md:93}` | path text (history; optional) |
| `docs/reference/finops/ledger.md:128` · `docs/reference/status_history/development_history.md:321` · `…/09_Testing_QA_and_Operations/04_implementation_status_tracker.md:330` | path text → `docs/completed/waves/…` |
| `AGENT.md:58, 60` | wave register paths → `docs/completed/waves/…` |
| `README.md:141` | `docs/project_planning/topics/00_OPEN_TOPICS/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md` → `docs/completed/waves/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md` |
| `docs/architecture/adr/ADR-Rev86-01-native-rust-containercontrol-gui.md:15` | path → `docs/completed/waves/Rev86_ContainerControl_Rust/01_analysis_and_plan.md` |
| `dev_and_test/tests/test_rev88_gastro_dolibarr.py:210` | `docs/01_project_topics/00_OPEN_TOPICS/Rev88_Gastronomy_Dolibarr` → `docs/completed/waves/Rev88_Gastronomy_Dolibarr`; line 203 `docs/01_project_topics/07_Cinema_Domain_and_Features` → `docs/project/topics/07_Cinema_Domain_and_Features` |

### 2f. Overview files

| File | Change |
|---|---|
| `docs/README.md:23` | `completed/` row: add `waves/` (14 wave files, moved 2027-01-01) |
| `docs/README.md:29` | `archive/` row: `superseded/` keeps two documents in full (exception) |
| `docs/README.md` retention table (~93-95) | add row: finished waves → `completed/waves/` |
| `docs/project/README.md` | add line: finished waves live in `../completed/waves/` |
| `docs/completed/README.md:26` | contents: add `waves/` section listing the five waves |
| `docs/archive/README.md` | see 2d |

## 6. Step 3 — Verification (after the edits)

```bash
python3 - <<'PY'   # same check as package B: count broken relative links; expect 0
import re, pathlib, posixpath
skip = ('docs/toolbox/', 'docs/templates/'); broken = []
for f in sorted(pathlib.Path('docs').rglob('*.md')):
    p = f.as_posix()
    if p.startswith(skip): continue
    txt = f.read_text(encoding='utf-8', errors='replace')
    for m in re.finditer(r'\]\(([^)\s]+)\)', txt):
        t = m.group(1).split('#')[0]
        if not t or t.startswith(('http','mailto:','tel:')) or '://' in t: continue
        if not pathlib.Path(posixpath.normpath(posixpath.join(posixpath.dirname(p), t))).exists():
            broken.append((p, t))
print('broken links:', len(broken)); [print(' ', b) for b in broken]
PY
# leftovers: expect no hits outside docs/toolbox and docs/templates
grep -rnE 'guidelines/CODING_GUIDELINES|guidelines/ARCHITECTURE|guidelines/GUIDELINES|adr/00_INDEX|02_saas_multi_tenancy|00_OPEN_TOPICS/Rev(84|85_ContainerControl|86|88|89)' \
  docs AGENT.md AGENTS.md README.md dev_and_test --include='*.md' --include='*.py' | grep -vE 'docs/toolbox|docs/templates'
find docs/completed/waves -type f | wc -l      # 14
ls docs/archive/superseded | wc -l             # 2 moved + SUMMARY.md
python3 -m unittest dev_and_test.tests.test_phase6_features_static dev_and_test.tests.test_rev88_gastro_dolibarr
```

Notes:

- The two Python tests already pointed at paths removed in the earlier docs restructure
  (`docs/01_project_topics`, `docs/04_status_and_history`); after 2d/2e they use current paths —
  run them to confirm (a code session is required to change test files).
- `docs/toolbox/` keeps its 13 own links (frozen folder); do not touch in this package.

## 7. Rollback

```bash
tar xzf /tmp/docs_backup_pkgC.tgz      # restores docs/, AGENT.md, AGENTS.md, README.md, tests, credentials
```

A human with Git access can also restore from the commit before the move.

## Appendix A — 9 open decisions (plan only, no action in Package C)

Taken from [`README.md`](README.md) §4. Each needs a decision by the named person before the
blocked features start.

| No. | Decision | Who | Blocks |
|---|---|---|---|
| 1 | VAT rates for tickets, food, drinks and combos | Tax adviser | FIN-001 to FIN-005, TD-06 |
| 2 | Mascot: lynx or owl | Client | MKT-055 |
| 3 | One sign-in form or two tabs | Client | IAM-003 |
| 4 | Leading system for invoices | Client, tax adviser | FIN-055 |
| 5 | Payment and terminal provider | Client | INT-013, POS-038 |
| 6 | Legal scope of accessibility duties | Lawyer | ACC-052, ACC-058 |
| 7 | Rights to film posters | Client | PRG-007 |
| 8 | Expiry of vouchers, points and levels | Lawyer, client | SHP-043, MEM-036, MEM-041 |
| 9 | Colour set: `tokens.css` (proposed) or `ch-theme.css` | Client | Redesign step 1, CI-27 |

## Appendix B — Code-side 350-line checks (plan only, no code change)

These places still enforce a 350-line limit for code files. The Markdown rule was already
changed in `AGENTS.md` / `AGENT.md` (2027-01-01); the code checks are **not** changed here and
belong to a later code task (see [`code-improvements/01-code-improvements.md`](code-improvements/01-code-improvements.md) §7).

| File | Lines | What |
|---|---|---|
| `dev_and_test/tools_dev/code_audit.py` | 73, 75, 136 | comment, `MAX_FILE_LINES = 350`, cap check |
| `dev_and_test/tests/test_rev71_rbac_static.py` | 105 | `assertLessEqual(…, 350)` |
| `dev_and_test/tests/test_rev71_seed_static.py` | 63, 68 | `test_module_files_under_350_lines` |
| `dev_and_test/tests/test_ai_toolbox_gui_tools_static.py` | 6, 27, 52 | `MAX_LINES = 350` + assertion |
| `dev_and_test/tests/test_media_studio_static.py` | 4, 26, 106 | `MAX_LINES = 350` + assertion |
| `dev_and_test/tests/test_rev84_bar.py` | 130, 151 | `assertLessEqual(…, 350)` |
| `dev_and_test/tests/test_rev84_brand.py` | 104 | `assertLessEqual(…, 350)` |
| `dev_and_test/tests/test_rev84_gastronomy.py` | 143 | `assertLessEqual(…, 350)` |
| `dev_and_test/tests/test_rev84_ai_rbac.py` | 127 | `assertLessEqual(…, 350)` |
| `dev_and_test/tests/test_rev84_modes.py` | 121 | `assertLessEqual(…, 350)` |
| `dev_and_test/tests/test_rev84_payroll.py` | 113 | `assertLessEqual(…, 350)` |
| `dev_and_test/tests/test_rev88_gastro_dolibarr.py` | 84, 122, 277 | `assertLessEqual(…, 350)` |
| `dev_and_test/tests/test_rev69_static.py` | 80 | comment only |

When that code task runs: remove the cap and assertions, then
`bash dev_and_test/tests/quality_gate.sh` and the listed unit tests must stay green.
