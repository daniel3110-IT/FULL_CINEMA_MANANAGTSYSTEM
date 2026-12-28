# HANDOFF_CHECKLIST.md — PLAN → ACT

## Pre-ACT (done in PLAN)
- [x] 7 slices mapped to exact files
- [x] Acceptance criteria per task
- [x] No human decision-gate items (no cost/infra choices)

## ACT start checklist
- [x] PLAN.md · TASKS.md · HANDOFF_CHECKLIST.md written
- [x] Slice 1 → 7 executed sequentially; each slice verified before next
- [x] BUG_FIX_LOG.md maintained (root cause + fix per bug — BUG-S1-01..S6-01 + notes)
- [x] code_audit.py → exit 0 at end ("clean – baseline-tolerated")
- [x] PHP/JS syntax verified on all touched files (re-read + structural checks; no PHP/Node CLI)
- [x] Existing suite shows zero new failures (257 python tests OK)

## ACT rules (repeat)
- No PLAN re-entry. Micro-plan inside ACT.
- 3 failures → stop & log.
- Targeted diffs only; ≤350 lines/file.
- Never invent table/column names — grep first.
- Do not touch production paths or commit secrets.

## Quick reference (verified paths)
- POS: `app/controllers/admin_pos.php` · `app/views/admin_pos.php` · `app/assets/js/pos_workspace.js` · `app/views/_pos_bar_modal.php`
- Chat: `app/assets/js/chat.js` (CINEHAUS-Bot widget)
- Payment: `app/includes/pos_payment.php` · `app/includes/pos_payment_client.php` · `app/includes/pos_booking.php`
- Nav: `app/includes/admin_nav.php` · `app/includes/management_nav.php`
- System cfg: `app/controllers/admin_system.php` · `app/views/admin_system.php`
- Nextcloud: `app/controllers/admin_nextcloud.php` · `app/views/admin_nextcloud.php`
- SaaS links: `app/views/admin_saas_links.php` · `app/controllers/admin_external_links.php` · `app/includes/external_links.php`
- Stats: `app/controllers/admin_statistics.php` · `app/views/admin_statistics.php`
- Accounting: `app/controllers/admin_accounting.php` · `app/views/admin_accounting.php` · `app/includes/accounting_overview.php`
- CSS: `app/assets/css/tokens.css` · `pos.css` · `pos_workspace.css` · `layout.css` · `components.css`
- Docker dev: `dev_and_test/docker_containers/` · Control GUI: `dev_and_test/tools_dev/cinehaus_control_gui.py`
- Schema: `app/sql/cinehausdb.sql` · Integrations: `app/includes/integrations.php`

---

## Rev. 84 — CineHouse Enterprise Expansion (PLAN → ACT handoff, 2026-12-24)

### Pre-ACT (done in PLAN)
- [x] Deep analysis: Rev. 83 baseline verified (78 routes, verify_rev83.sh PASS=11, 56 tests OK)
- [x] Roles/skills/blueprints activated via routing matrix (T3, on-demand only)
- [x] Ordered slice plan S0–S7 with exact file targets + acceptance commands (PLAN.md addendum)
- [x] Decision gate §2c: D1–D8 approved option A by user ("all okay", 2026-12-24)
- [x] Plan staged in /tmp (plan mode blocks project writes): rev84_PLAN_addendum.md,
      rev84_TASKS_addendum.md, rev84_HANDOFF_addendum.md, rev84_WAVE_EXECUTION_PLAN.md

### ACT start checklist (fresh chat, deepseek/deepseek-v4.1-flash-1214)
- [x] S0: append the three /tmp addenda to PLAN.md / TASKS.md / HANDOFF_CHECKLIST.md;
      create wave folder doc from rev84_WAVE_EXECUTION_PLAN.md; ledger note
- [x] Read AGENTS.md + AGENT.md + PROJECT_PROFILE.yaml before any edit
- [x] Execute S1→S7 strictly in order; each sub-slice closes all 8 gates before the next
- [x] Gates per slice: code_audit.py · php_lint_fallback.py app · unittest test_rev84_* ·
      verify_rev83.sh (baseline) · secret_scanner.py · wc -l <=350
- [ ] Operator gates (Dev host, stack up): smoke.sh · e2e_core_only.sh · e2e_rbac.sh · schema import
- [x] 3 consecutive failures → STOP, log BUG_FIX_LOG.md, escalate (§2d); no 4th blind fix
- [x] No Git writes (§11c) · Dev/Test only (§2e) · secrets only .env · no new deps/CDN/framework

### Quick reference (verified paths)
- Router/enum/aliases: `app/index.php` · RBAC map: `app/includes/auth.php` (`seiten_recht_map`)
- Mode allowlists: `app/includes/app_mode.php` · nav: `admin_nav.php` / `management_nav.php`
- Schema (single guarded file): `app/sql/cinehausdb.sql` · halls: `app/tools/generate_halls.php`
- Time: `app/includes/time_tracking.php` · exports: `accounting_timelog_export.php`, `cli/payroll_export.php`
- AI: `app/includes/ai.php`, `llm_bridge.php`, `rag.php` · NC: `nextcloud_client.php` (`ocs()`)
- Flags: `app/includes/integrations.php` + `dev_and_test/docker_containers/integrations.json`
- Tokens: `app/assets/css/tokens.css`, `luxury.css`, chain `cinehaus.css` · icons: `app/tools/icon_generator.php`
- Tests: `dev_and_test/tests/` (`test_rev83_static.py` pattern, `rbac_matrix.csv`, `verify_rev83.sh`)
- API: `app/api/index.php` + `openapi.yaml` · contracts: `docs/reference/openapi/*.yaml`
