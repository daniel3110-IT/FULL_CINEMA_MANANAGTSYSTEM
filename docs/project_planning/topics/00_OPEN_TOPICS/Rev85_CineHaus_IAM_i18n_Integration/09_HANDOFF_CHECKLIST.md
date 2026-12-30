# Rev. 85 — 09_HANDOFF_CHECKLIST.md (Deliverable 10: PLAN -> ACT Handoff + HARD STOP)

## Pre-ACT (done in PLAN, qwen/qwen3.6-plus)
- [x] AGENT.md + AGENTS.md + PROJECT_PROFILE.yaml + .clinerules read.
- [x] Targeted audit: i18n, auth/LDAP/SSO, schema/seeds, nav, public pages, credentials, open-topics (01).
- [x] 10 deliverables drafted: 00 execution/governance · 01 audit · 02 schema diff · 03 LDAP/IAM ·
      03b 60-role registry · 04 seed/content/SVG · 05 API/adapters · 06 frontend/file-split ·
      07 docs/open-topics · 08 slices/verification · 09 handoff.
- [x] Ordered slices S0-S15 + exact CLI verification matrix (08).
- [x] Decision gates D-85-01..10 + assumptions A1-A6 listed for human approval (00 §3/§5).
- [x] Plan staged in /tmp/cline_rev85_*.md (plan mode blocks PROJECT PATH writes; Rev84 precedent).
- [ ] **HUMAN APPROVAL of decisions D-85-01..10 + assumptions A1-A6 (esp. truncated §2 reconstruction A1,
      IMDb/TMDB external-API cost gate D-85-07, cloud instances D-85-10, customer ID band A6).**

## Persistence into PROJECT PATH (ACT S0 — plan mode cannot write project files)
```bash
# Run in ACT MODE after approval (deepseek/deepseek-v4.1-flash-1214):
D=docs/project/topics/00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration
mkdir -p "$D"
cp /tmp/cline_rev85_00_EXECUTION_PLAN.md        "$D/00_EXECUTION_PLAN.md"
cp /tmp/cline_rev85_01_AUDIT_AND_GAP.md         "$D/01_AUDIT_AND_GAP.md"
cp /tmp/cline_rev85_02_SCHEMA_MIGRATION_DIFF.md "$D/02_SCHEMA_MIGRATION_DIFF.md"
cp /tmp/cline_rev85_03_LDAP_IAM_BLUEPRINT.md    "$D/03_LDAP_IAM_BLUEPRINT.md"
cp /tmp/cline_rev85_03b_ROLE_REGISTRY.md        "$D/03b_ROLE_REGISTRY.md"
cp /tmp/cline_rev85_04_SEED_CONTENT_SVG.md      "$D/04_SEED_CONTENT_SVG.md"
cp /tmp/cline_rev85_05_API_ADAPTER_BLUEPRINT.md "$D/05_API_ADAPTER_BLUEPRINT.md"
cp /tmp/cline_rev85_06_FRONTEND_FILE_SPLIT.md   "$D/06_FRONTEND_FILE_SPLIT.md"
cp /tmp/cline_rev85_07_DOCS_OPEN_TOPICS.md      "$D/07_DOCS_OPEN_TOPICS.md"
cp /tmp/cline_rev85_08_SLICES_VERIFICATION_MATRIX.md "$D/08_SLICES_VERIFICATION_MATRIX.md"
cp /tmp/cline_rev85_09_HANDOFF_CHECKLIST.md     "$D/09_HANDOFF_CHECKLIST.md"
# + ledger note in docs/reference/finops/ledger.md; update OPEN_TOPICS_STATUS.md + 00_OPEN_TOPICS/00_EXECUTION_PLAN.md index.
```

## ACT start checklist (fresh chat)
- [ ] Read AGENTS.md + AGENT.md + PROJECT_PROFILE.yaml + this handoff before any edit.
- [ ] Confirm human approval of D-85-01..10 / A1-A6 recorded in wave ADR.
- [ ] S0 persist plan set; then execute S1->S15 strictly in order; each sub-slice closes all 8 gates.
- [ ] Gates per slice: code_audit.py · php_lint_fallback.py app · unittest test_rev85_* · verify_rev83.sh ·
      verify_rev84.sh · secret_scanner.py · wc -l <550 (new files).
- [ ] Operator gates (Dev host): schema import idempotent · ldap-render/reset · seed_rev85 · count SQL ·
      smoke.sh · e2e_core_only.sh · e2e_rbac.sh · e2e_admin_shell.sh.
- [ ] 3 consecutive failures -> STOP, log BUG_FIX_LOG.md, escalate (§2d); no 4th blind fix.
- [ ] No Git writes (§11c) · Dev/Test only (§2e) · secrets only .env · no new deps/CDN/framework ·
      English canonical identifiers · full DE/EN i18n · single guarded schema · FE↔BE versioned contract.

## Quick reference (verified paths)
- Router/enum/aliases: app/index.php · RBAC: app/includes/auth.php (seiten_recht_map/rechte_laden/hat_recht/route_guard)
- i18n: app/includes/i18n.php (__t, i18n_sprache) · flags: app/includes/integrations.php (integration_enabled/guard)
- LDAP: app/includes/{ldap_client,ldap_config,auth_ldap,iam_sync_lib}.php · templates dev_and_test/docker_containers/ldap/templates/
- SSO: app/includes/{sso_bridge,sso_client,sso_config}.php · ERP: app/includes/erp_client.php (dolibarr/invoiceninja)
- Nextcloud: app/includes/nextcloud_client.php (ocs/dav/caldav) · Talk: talk_client.php · schema app/sql/cinehausdb.sql
- Seeds: dev_and_test/tes_seed/seed_all.php + seed_massive.php (modular bands) · generators app/tools/ · nav admin_nav/management_nav.php
- Tests: dev_and_test/tests/ (verify_rev83.sh, verify_rev84.sh, rbac_matrix.csv, test_rev84_*.py pattern)
- API: app/api/{index,v2,internal}.php + openapi.yaml/v2_openapi.yaml · docs/reference/openapi/

## HARD STOP
PLAN complete. No application code written. Await human approval of decisions/assumptions, then switch to
ACT MODE (deepseek/deepseek-v4.1-flash-1214) in a fresh chat to persist the plan (S0) and execute S1-S15.

## APPROVAL (recorded 2026-12-24)
- [x] **HUMAN APPROVAL granted** — D-85-01..10 + A1-A6 approved as recommended (user, plan-mode question).
- [x] User directive: complete EVERYTHING (all spec sections + Deliverables 1-10 + slices S0-S15); order flexible.
- [x] **ACT executed (2026-12-24):** wave docs persisted in this folder; schema (12 new tables),
      9 new routes, `seed_rev85/` (7 modules), permission union (`auth.php`), orchestrator + sync
      services landed; 530 unittest green (see `../Rev85_ContainerControl_Standalone/03_completion_report.md`).
- [x] Docs sync completed by the Deepdrift audit 2026-12-24 (README/AGENT/hub/ledger updated;
      measured facts: 96 routes, 89 tables, 38 sim services). Remaining follow-ups: wave-adr test
      coverage and the P0–P5 roadmap in `docs/reference/deepdrift_reports/06_Testing_Granular_Timeline_and_Action_Plan.md`.
