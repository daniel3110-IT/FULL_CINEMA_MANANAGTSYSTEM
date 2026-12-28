# Rev. 85 — 08_SLICES_VERIFICATION_MATRIX.md (Deliverable 9: Ordered Slices + Verification)

> Execute S0->S15 strictly in order in ACT MODE (deepseek/deepseek-v4.1-flash-1214, fresh chat).
> Each slice = full 8-gate loop (AGENTS.md §2 / workflows/05). No next slice while a gate is red.
> 3 consecutive failures -> STOP + BUG_FIX_LOG.md + escalate (§2d). No Git writes (§11c). Dev/Test only (§2e).
> "agent" = runnable in agent shell; "operator" = Dev host with stack up (MariaDB/Docker/PHP CLI).

## Global gates (run per slice on touched files)
```bash
python3 dev_and_test/tools_dev/code_audit.py                 # agent · exit 0 (English/secret/style)
python3 dev_and_test/tools_dev/php_lint_fallback.py app      # agent · 0 findings (no PHP CLI here)
python3 -m py_compile <touched.py> ; bash -n <touched.sh>    # agent
python3 -m unittest discover -s dev_and_test/tests -p 'test_rev85_*.py'   # agent · new tests
bash dev_and_test/tests/verify_rev83.sh                      # agent · baseline PASS=11
bash dev_and_test/tests/verify_rev84.sh                      # agent · Rev84 regression
python3 ../00_AI_PROJECT_TEMPLATES/scripts/audit/secret_scanner.py        # agent · 0 findings
wc -l <touched files>                                        # agent · every NEW file <550
php -l <touched.php>                                         # operator
sudo mariadb -u root < app/sql/cinehausdb.sql                # operator · idempotent (2nd run=0 changes)
```

## Slice plan
| Slice | Scope | Primary files (N=new) | Acceptance / verification |
|---|---|---|---|
| S0 | Persist plan set + wave folder + ledger note + purge freeze | copy /tmp/cline_rev85_*.md -> docs/project/topics/00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration/; N wave 00_EXECUTION_PLAN.md; docs/reference/finops/ledger.md | files exist <550 ln; ledger note; confirm assumptions A1-A6 + decisions D-85-01..10 approved |
| S1 | §0 legacy purge + clean-slate reset/seed idempotent | purge list (01 §9); scripts/test_reset.sh; cli/install_clean.php; database/seeds/dev_test/seed_manifest.json; N dev_and_test/bin/purge_legacy.sh | bash -n purge_legacy.sh; dry-run lists targets; reset+seed twice = identical counts; 0 orphan staff hashes; status history intact |
| S2 | §0.5 English-canonical + i18n foundation | includes/i18n.php; N includes/i18n_dictionary.php; N views/_lang_switcher.php; N assets/js/i18n.js + i18n_dict.js; header.php; admin_panel_shell.php | localized_field() unit test; switcher persists public↔mgmt; grep 0 un-wrapped static UI strings; code_audit 0 |
| S3 | Two-tier LDAP DIT + 60-role registry schema | app/sql/cinehausdb.sql (Department/DepartmentRecht/PersonalRolle ALTER); N ldap/templates/{15_departments,16_roles}.ldif.tpl; 00_structure/05_acl tpl; bin/ldap-render.sh | schema import idempotent; ldap-render bash -n; ldapsearch ou=roles count=60, ou=departments=6 (operator) |
| S4 | Account inventory 1 super-admin + 2 QA + 250 emp | N cli/seed_rev85/ldap_staff.php; N ldap/templates/{20_staff,21_emp_001_125,22_emp_126_250}.ldif.tpl; credentials/01_ldap_accounts.md | ldapsearch ou=people=253; each emp 2-4 roles; uniform password bind OK; DB band 80000-80249 PassHash='!ldap' (operator) |
| S5 | Zero local staff credentials + permission union engine | includes/auth.php split (auth/{rbac,roles,permissions,guards}); auth_ldap.php; iam_sync_lib.php; cli/seed_personal.php+seed_bulk.php+seed_mode_accounts.php rework; app/sql purge UPDATE | unit: union(roles∪dept) correct; mgmt short-circuit; 0 local staff PassHash starting '$'; e2e_rbac.sh 60-role matrix (operator) |
| S6 | Cross-service SSO entitlements + multi-instance hub schema | app/sql (ServiceIntegrationInstance/ServiceEndpoint/ServiceSyncLog); includes/sso_bridge.php; N cli/seed_rev85/service_instances.php; integrations.php | schema idempotent; 6 local instances seeded; cloud IsActive=0; sso token unit test; core-only OFF gate |
| S7 | IntegrationOrchestrator + 5 sync services | N includes/integration_orchestrator.php; N includes/sync/{nextcloud,dolibarr,invoiceninja,mail_group,teamchat}_sync.php | unit (mocked clients) ok/error/skipped; OFF=>no network; idempotent push; ServiceSyncLog written; never throws |
| S8 | Embedded Nextcloud workspace + accordion mgmt UI | admin_panel_shell.php; management_nav.php; admin_nav.php; N assets/js/accordion.js; N css/components/accordion.css; N views/admin_services/workspace.php | accordion auto-expand active route + localStorage; 10 groups; layout-regression 360/768/1280; NC deep-links render |
| S9 | Bilingual roles/departments UI | N pages|controllers|views/admin_iam.php + views/admin_iam/{roles,departments,employees}.php; auth.php map | role picker DE/EN; permission matrix renders union; iam.manage gate 403 for non-mgmt; test_rev85_iam.py |
| S10 | Bilingual movies/news/events/editions + IMDb + live search | app/sql (Film ALTER/ImdbRecord/ShowtimeEdition/Auffuehrung ALTER/Special ALTER); N includes/imdb_lookup.php; N cli/seed_rev85/{movies_imdb,news_events}.php; N assets/js/movie_search.js; views/film.php+_film_editions.php; api/v2.php | movies/search returns bilingual DTO; edition guard; 400 films+ImdbRecord seeded; news/events DE/EN; test_rev85_movies.py |
| S11 | Bilingual gastronomy + fan-shop (350-400) | app/sql (Snack/MenuItem/BarDrink ALTER + FanShopItem/Order/OrderItem); N cli/seed_rev85/{fnb_catalog,fanshop}.php; N pages|controllers|views/fanshop.php + admin_fanshop.php; includes/gastronomy.php/bar.php/snacks.php | F&B count 350-400 bilingual; dietary/allergen pills DE/EN; fanshop order server-recomputed; test_rev85_fnb.py |
| S12 | Bilingual hall tech (Atmos/4D) + compatibility guards | app/sql (Saal ALTER); N includes/hall_tech.php; N cli/seed_rev85/hall_tech.php; N pages|controllers|views/admin_halltech.php; controllers/reservation.php/seats.php; tools/generate_halls.php | validate_edition_for_hall unit (4d↔4dx/dbox, atmos↔dolby_atmos); mismatch 422; hall SVG badges; test_rev85_halltech.py |
| S13 | Bilingual document templates + CRUD | app/sql (DocumentTemplate + Gutschein/Rechnung/Reservierung ALTER); N cli/seed_rev85/templates.php; N pages|controllers|views/admin_templates.php + views/admin_templates/{editor,preview}.php; includes/pdf.php/receipt.php | 10 templates (5 kinds×de/en); placeholder render + live preview; CRUD templates.manage; invoice/voucher/booking render DE/EN; test_rev85_templates.py |
| S14 | 600 customers/orgs + B2B/school | app/sql (Organization + Benutzer ALTER); N cli/seed_rev85/{customers_orgs,roles_departments}.php; N pages|controllers|views/admin_organizations.php; includes/group_booking.php | 500 customers+100 orgs; B2B/school booking; organization.manage gate; test_rev85_orgs.py |
| S15 | Docs/ADR/open-topics sync + full regression | docs/** (07 plan); README/AGENT facts; N docs/architecture/adr/ADR-Rev85-01..10; current_state.md | full unittest discover green (0 new failures); verify_rev83+rev84 PASS; code_audit 0; secret scan 0; all new files <550 |

## Count verification SQL (operator, after seed_rev85)
```sql
SELECT COUNT(*) FROM Benutzer WHERE ID_Benutzer BETWEEN 80000 AND 80249;      -- 250 LDAP staff
SELECT COUNT(*) FROM Benutzer WHERE PassHash LIKE '$%' AND Rolle IN('mgmt','mitarbeiter') AND LdapUid IS NOT NULL; -- 0
SELECT COUNT(*) FROM PersonalRolle;                                            -- 60
SELECT COUNT(*) FROM Department;                                               -- 6
SELECT COUNT(*) FROM Film WHERE ID_Film BETWEEN 95000 AND 95399;               -- 400
SELECT COUNT(*) FROM ImdbRecord;                                               -- >=400
SELECT COUNT(*) FROM Organization;                                             -- 100
SELECT COUNT(*) FROM DocumentTemplate;                                         -- 10
SELECT COUNT(*) FROM ServiceIntegrationInstance WHERE Deployment='local';      -- 6
```
## LDAP verification (operator)
```bash
bash dev_and_test/docker_containers/bin/ldap-render.sh && bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes
docker exec cinehaus-ldap ldapsearch -x -H ldap://localhost -D cn=admin,dc=cinehaus,dc=local -w "$LDAP_ADMIN_PASS" -b ou=people,dc=cinehaus,dc=local dn | grep -c '^dn:'   # 253
docker exec cinehaus-ldap ldapsearch -x -H ldap://localhost -D cn=admin,dc=cinehaus,dc=local -w "$LDAP_ADMIN_PASS" -b ou=roles,dc=cinehaus,dc=local dn | grep -c '^dn:'      # 60
```
## Operator HTTP gates (stack up)
```bash
bash dev_and_test/tests/smoke.sh http://localhost:8081
bash dev_and_test/tests/e2e_core_only.sh        # core with ALL integrations OFF
bash dev_and_test/tests/e2e_rbac.sh             # 60-role union matrix
bash dev_and_test/tests/e2e_admin_shell.sh      # admin/management routes 200
```
