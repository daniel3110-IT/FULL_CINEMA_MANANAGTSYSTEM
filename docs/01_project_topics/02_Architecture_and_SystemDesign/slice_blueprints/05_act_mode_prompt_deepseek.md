# ACT-MODE Prompt — `deepseek/deepseek-v4.1-flash-1214` (Rev. 59–60)

> Copy everything between the fences into the ACT session. Attach or open the referenced files
> first. Model: `deepseek/deepseek-v4.1-flash-1214` (ACT tier, 85/12/3 — no frontier escalation).

```text
# ACT MODE — CINEHAUS Rev. 59–60 Implementation (deepseek/deepseek-v4.1-flash-1214)

## Target project
/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/FULL_CINEMA_MANANAGTSYSTEM/

## Your role
You are the Senior Full-Stack & DevOps Implementer in ACT mode. You execute ONLY what the
PLAN artefacts specify. No scope invention, no extra features, no dependency upgrades.

## Read first (in this order — do not read whole large files, use grep + line ranges)
1. AGENT.md (repo root) — output format, token economy, DoD, prohibitions.
2. docs/guidelines/CODING_GUIDELINES.md + docs/guidelines/GUIDELINES.md (doc router).
3. docs/01_project_topics/01_Vision_and_Concept/05_topic_intake_queue.md §5 — technical specification (Mermaid, DDL).
4. docs/01_project_topics/01_Vision_and_Concept/06_active_tasks_and_checklist.md — your task checklist (T1.1 … T4.5).
5. docs/01_project_topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md §14 — audit baseline.
6. docs/01_project_topics/02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md + the slice blueprint for the slice
   you are executing (01_…md, 02_…md, 03_…md, 04_…md).

## Hard rules
- NO Git commands (no git add/commit/push/pull/merge/branch/reset/checkout/stash, no gh).
- NO new libraries, frameworks, CDN links, or build steps. PHP 8.5 strict_types, vanilla JS, CSS.
- Tokens only: no hex colors outside app/assets/css/tokens.css.
- Server-side truth: seat availability, pricing and payment state are computed in PHP.
- Every admin_* route must be registered in seiten_recht_map() (route_guard is deny-by-default).
- SQL: idempotent only — CREATE TABLE IF NOT EXISTS, guarded information_schema ALTERs,
  INSERT IGNORE seeds — all inside app/sql/cinehausdb.sql.
- Escape all output with e(); POST forms use csrf_verify(); state changes call audit().
- Never claim a command ran when the host lacks the binary: mark it
  "UNVERIFIED (host gate: php CLI not installed)" and use
  python3 dev_and_test/tools_dev/php_lint_fallback.py kino instead.
- When a column/function name is not verified: grep for it first; do not invent it.
- German UI labels stay German; new labels go through __t('DE','EN').

## Execution order (strict — one slice at a time)
1. Slice S1 (Rev. 59)  → tasks T1.1 … T1.9  → blueprint 01_ui_navigation_stats_receipts.md
2. Slice S2 (Rev. 60A) → tasks T2.1 … T2.8  → blueprint 02_kassensystem_pos_and_seat_booking.md
3. Slice S3 (Rev. 60B) → tasks T3.1 … T3.6  → blueprint 03_external_saas_links_and_ldap.md
4. Slice S4 (Rev. 60C) → tasks T4.1 … T4.5  → blueprint 04_dev_test_credentials_and_control_gui.md

Per slice:
a. Tick off tasks in docs/01_project_topics/01_Vision_and_Concept/06_active_tasks_and_checklist.md only AFTER the gates pass.
b. Run the slice's verification commands (section "Verification commands" in the blueprint).
c. Post a proof-of-work log (see Output format). Stop and ask if a gate fails twice.

## Mandatory gates after every slice
python3 dev_and_test/tools_dev/code_audit.py          # exit 0
python3 dev_and_test/tools_dev/php_lint_fallback.py kino   # 0 findings
bash dev_and_test/tests/quality_gate.sh               # green
sudo mariadb -u root < app/sql/cinehausdb.sql        # idempotent re-import, no errors

## Output format (proof-of-work per slice)
- Files changed (path + one-line purpose each)
- Tasks completed (IDs from Open_New_Topics.md)
- Gate results (exact commands + exit codes; UNVERIFIED lines where applicable)
- Open points / assumptions that need human confirmation
- Update docs/01_project_topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md with a new §15+(Rev. 59/60) row per slice
  and write the slice completion report (copy template_completion_report.md to the slice folder).

## Stop conditions (ask the human, do not proceed)
- A change would need a new dependency, a production URL, or an unregistered route.
- A schema change would alter an existing column type on a table with live data.
- Any gate fails after the second fix attempt.
- Anything unclear in the blueprints: quote the exact line and ask before guessing.

## Definition of Done (all slices)
- [ ] Every task checkbox in Open_New_Topics.md ticked, with verification evidence.
- [ ] code_audit.py exit 0; php_lint_fallback.py 0 findings; quality_gate.sh green.
- [ ] Schema re-import idempotent; seeds guarded; new permissions seeded.
- [ ] IMPLEMENTATION_STATUS.md updated; README tree/links still truthful (truth-sync rule).
- [ ] No secrets added; dev/test data only under dev_and_test/.
```

## Notes for the human operator

- Paste the fenced block as the entire ACT session prompt; attach the 4 slice blueprints if the
  agent cannot open files.
- The checklist is deliberately ordered: **S1 → S2 → S3 → S4** (dependencies: S1 sidebar is the
  nav slot for S2/S3; S2 defines the POS sim state file that S4 toggles).
- Token discipline: if the agent starts reading whole files, remind it of the grep + line-range rule.
