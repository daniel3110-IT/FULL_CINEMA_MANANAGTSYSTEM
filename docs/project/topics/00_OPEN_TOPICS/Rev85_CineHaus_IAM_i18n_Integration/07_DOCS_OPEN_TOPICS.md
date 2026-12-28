# Rev. 85 — 07_DOCS_OPEN_TOPICS.md (Deliverable 8: Documentation & Open Topics Update Plan)

> English docs. Touch docs only where behaviour/files/schema changed (AGENT.md §7). Preserve all prior
> status-history entries (never delete docs/reference/status_history/). Update both READMEs + requirement status.

## 1. dev_and_test/credentials/* (rewrite)
- 01_ldap_accounts.md: new two-tier DIT (ou=departments+ou=roles), 6 departments + 60 roles table,
  super_admin DN/uid/mail/password, qa01/qa02, emp001-250 algorithm + uniform Staff#2026x, service binds,
  ldapwhoami/ldapsearch verify commands, ldap-render/ldap-reset steps. Remove flat ou=groups 9-account table.
- 02_app_accounts.md: ZERO local staff credentials (PassHash='!ldap'); keep cinewebadmin break-glass
  (ADR-Rev83-02) + customer demos (Kunde#2026x) + organizations; remove kasse/einlass/service/buchhaltung
  local staff logins; document LDAP-only staff login flow.
- 03_rbac_matrix.md: 60-role -> permission union matrix (roles ∪ departments); mgmt short-circuit;
  e2e_rbac.sh expectations per role; auditor.readonly write veto.
- 04_seed_data.md: Rev85 bands/counts (04 §2), idempotency, --reset/--only/--dry-run.
- credentials.json + env_test.example: add LDAP_BIND_PASS/LDAP_NC_BIND_PASS/CINEHAUS_SSO_SECRET/
  DOLIBARR_API_KEY/INVOICE_NINJA_API_TOKEN/STALWART_* ENV NAMES (values fictional/.env only).
- 00_README.md: index update. Purge root test_credentials.md + backupdata_notauch/ (S1).

## 2. docs/project/topics/*
- NEW folder 00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration/ <- persist /tmp/cline_rev85_*.md set
  (00..09 + 03b) in ACT S0. Add 00_EXECUTION_PLAN.md index row linking the wave.
- OPEN_TOPICS_STATUS.md: add Rev85 rows (IAM/i18n/integration-hub/fan-shop/templates/hall-tech/imdb/orgs)
  with status PLAN->ACT; link wave folder. Update _New_Topics.md / Open_New_Topics.md intake (T20.5 seed
  separation, T20.6 archive move resolved by S1).
- 99_undievinet/SPEC_rbac_roles_and_ldap.md: add Rev85 superseding note (8->60 roles, two-tier DIT).
- 04_Backend_and_API/02_auth_and_rbac.md: union engine + zero-local-credential policy.
- 03_Database_and_DataModels/02_core_schemas.md: new tables + bilingual columns.
- 07_Cinema_Domain_and_Features/05_gastronomy_bar_lounge.md: fan-shop + bilingual F&B + hall tech.

## 3. docs/architecture/adr/* (NEW ADR-Rev85-01..10 + 00_INDEX update)
01 550-line-cap override + single-schema exemption · 02 two-tier LDAP DIT migration + legacy alias ·
03 zero-local-staff-credentials + break-glass retention · 04 uniform fictional test passwords ·
05 permission union (roles ∪ departments) · 06 multi-instance integration hub model ·
07 IMDb local dataset + optional TMDB bridge (no invented API) · 08 new modules (fanshop/templates/edition/halltech/imdb) ·
09 seed ID bands + collision avoidance · 10 cloud instances config-only OFF (§2c).

## 4. Other doc sync
- docs/reference/finops/ledger.md: Rev85 budget header + model policy snapshot (PLAN qwen3.6-plus / ACT deepseek-v4.1-flash).
- docs/reference/status_history/current_state.md (ch.3x) + development_history.md: Rev85 facts (routes/tables count).
- README.md + AGENT.md §4 fast facts: route/table counts, new modules, 60 roles, bilingual policy.
- docs/architecture/guidelines/LANGUAGE_AND_RBAC_GOVERNANCE.md: 100% DE/EN dynamic-content rule + English-canonical identifiers.
- docs/reference/openapi/*.yaml + app/api/openapi.yaml + v2_openapi.yaml: new endpoints (05 §1).
- docs/guides/setup/quick_start.md + seed_dev_test.md: clean-slate reset/seed (S1) + seed_rev85 steps.
- docs/project/topics/BUG_FIX_LOG.md: maintained per slice (§2d circuit breaker).

## 5. Acceptance
- code_audit.py exits 0 (English-only, secret gate); secret_scanner.py 0 findings; no real credentials committed;
  all new docs <550 ln; index/README links resolve; prior history intact.
