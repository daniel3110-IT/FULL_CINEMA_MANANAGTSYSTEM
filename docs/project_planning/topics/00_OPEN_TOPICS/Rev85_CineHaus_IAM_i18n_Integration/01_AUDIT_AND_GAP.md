# Rev. 85 — 01_AUDIT_AND_GAP.md (Deliverable 2: Codebase & Gap Audit)

> Verified via targeted grep + line-range reads (read-only). Paths relative to PROJECT PATH.

## 1. i18n / locale
- app/includes/i18n.php (135 ln): __t('DE','EN'), i18n_sprache() (session>cookie cinehaus_sprache>de),
  i18n_sprache_setzen(), i18n_sprachlink(), i18n_flagge() (inline SVG), i18n_relativ(). DE default.
- index.php: ?sprache=de|en PRG redirect; enum Seite (87 cases); requires i18n.php early.
- JS: L(de,en) helper via <html lang> (validate/seats/combo/pos_workspace/chat/consent).
- Admin bilingual since Rev. 83 (ADR-Rev83-04c). GAP: no central dictionary registry; no DB-content
  locale resolver; coverage not enforced; many DB fields DE-only.
- Already bilingual DB: Film.TitelEn/BeschreibungEn; News.TitelDE/TextDE/TitelEN/TextEN;
  WikiArtikel.TitelEN/InhaltEN/Sprache(de|en|both); CastCrew.NameEn/RolleEn/BeschreibungEn;
  FilmKollektion.NameEn/BeschreibungEn; Snack.NameEn; MenuItem.NameEn/DescriptionEn;
  MenuPlan.TitleEn/DescriptionEn; BarDrink.NameEn/TastingNotesEn.
- GAP (DE-only / missing): Saal (Name only, NO description), Special.Name/Beschreibung, Sitzklasse.Name,
  Gutschein, role registry (PersonalRolle.Bezeichnung DE-only), dietary/allergen labels, showtime
  editions, fan-shop (absent), document templates (absent), hall tech descriptions (absent).

## 2. auth / LDAP / SSO
- app/includes/auth.php (715 ln — SPLIT): benutzer_id(153), hat_aktive_mitgliedschaft(275),
  requireCineClub(286), seiten_recht_map(328, route->permission, fail-closed admin_*),
  rechte_laden(403, JOIN MitarbeiterRolle->RolleRecht = role union), hat_recht(428, mgmt short-circuit),
  darf_schreiben(445, auditor.readonly veto), benutzer_rollen(454), requireRecht(480), requireRolle(499),
  route_guard(535). GAP: no department-inherited permissions; no super_admin concept beyond mgmt.
- app/includes/auth_ldap.php (194 ln): ldap_anmeldung/ldap_authentifizieren/ldap_benutzer_provisionieren;
  JIT by LdapUid; AuthQuelle='ldap', PassHash='!ldap'; mgmt iff group 'admins'; MitarbeiterRolle Quelle='ldap'.
- app/includes/ldap_client.php (497 ln): LdapClient findePerson/pruefeBenutzerBind/gruppenVon/kontoAnlegen/
  kontoAktualisieren. ldap_config.php (116): ldap_konfig() env/manual, ldap_ist_aktiv() tri-state.
- app/includes/iam_sync_lib.php (175): iam_pull (LDAP groups->MitarbeiterRolle), iam_push (local->LDAP).
- app/includes/sso_bridge.php (149): HMAC handoff tokens (CINEHAUS_SSO_SECRET), sso_token_erzeugen/pruefen,
  sso_weiter_url/sso_logout_url; dormant unless integration_enabled('sso')+secret>=16.
- app/includes/sso_client.php (257): Authentik OIDC (discover/pkce/authorizeUrl/exchangeCode/userInfo).
- Current DIT: dc=cinehaus,dc=local -> ou=people, ou=groups (admins+8 roles+legacy service_staff), ou=services.
  9 accounts. Templates ldap/templates/{00_structure,05_acl,10_test_users}.ldif.tpl -> bin/ldap-render.sh
  -> generated/; bootstrap/ copies; bin/ldap-reset.sh. GAP: NO ou=departments/ou=roles/60 roles/emp001-250/super_admin.
- Local staff seeds STILL present (purge target): cli/seed_personal.php, seed_bulk.php (staff),
  seed_mgmt.php, seed_mode_accounts.php (#88001/88002 argon2id), database/seeds/dev_test/sql/01+02 (staff).
  Break-glass: admin@cinehaus.local (ID130, AuthQuelle='lokal'), cinewebadmin (ADR-Rev83-02).

## 3. DB schema / migrations / seeds
- app/sql/cinehausdb.sql (3218 ln, 77 tables, single guarded file, root import). Key tables:
  Benutzer(337: PassHash,Rolle enum kunde/mgmt/mitarbeiter,LdapUid,AuthQuelle,LdapSyncOffen,AccountMode),
  Mitarbeiter(1562), PersonalRolle(1603: ID_Rolle,Schluessel,Bezeichnung,Sortierung — NO dept/bilingual),
  RolleRecht(1611), MitarbeiterRolle(1619: Quelle lokal/ldap), Film(37), Saal(174: Typ gross/klein/imax/lounge/club,
  Formate 2D/2D+3D — NO tech features/desc), Sitzklasse(233), Special(250), Auffuehrung(601 — NO edition),
  Reservierung(780), Gutschein(843), Snack(874), News(1211), Rechnung(1370), MenuItem(2790), MenuPlan(2807),
  DiningTable(2825), TableReservation(2835), BarDrink(2956), BarPreorder(2973), Holiday(3055), TipPool(3062),
  OpsZone(3169), Schicht(2715), KassenTransaktion(2142), WikiArtikel(1035).
- Legacy migration files (purge): app/sql/{03_archive_migration(+_down),09_castcrew_migration(+_down),
  11_slice01_schema_sync,12_slice05_imax_format,13_pos_zreport_columns}.sql. KEEP 00_setup_db_and_users.sql,
  grants_cinehaus_app.sql (referenced).
- Seed orchestration: cli/seed_all.php (144 ln, chain via exec per seeder); cli/seed_massive.php (modular:
  seed_massive/{customers,staff,catalog,concessions_erp}.php; bands customers 50000-79999, staff 80000-84999,
  catalog 90000+; mt_srand(71); chunk<=500; INSERT IGNORE idempotent; --reset/--only/--dry-run).
  database/seeds/dev_test/{seed_manifest.json,run_dev_test_seeds.sh,sql/01..10}. cli/install_clean.php (Mode A).
- GAP: no fan-shop, no ImdbRecord, no ShowtimeEdition, no HallTech, no DocumentTemplate, no
  ServiceIntegrationInstance/ServiceEndpoint, no Department/DepartmentRecht, no bilingual role metadata.

## 4. Management UI / navigation
- app/includes/management_nav.php: $managementGruppen grouped array __t(label)=>[route=>[label,icon]];
  rendered by admin_panel_shell.php. admin_nav.php = Admin-Interface sidebar. GAP: NOT accordion (no
  stateful collapse/auto-expand); sections differ from spec's 10 accordion groups.
- Spec accordion groups: Identity & Staff, Connected Services & Workspace, Customers & B2B, Programming,
  Halls & Films, Gastronomy, Shop & Dolibarr ERP, Bookings, Vouchers, Finance & Invoice Ninja, Operations & System.
- app/views/admin_system.php (853 ln — SPLIT), admin_ai.php (565 ln — SPLIT).

## 5. Public movie / booking / news pages
- routes: program, film, screening, seats, reservation, reservation_ticket, snacks, combo, specials, deals,
  vouchers, news (via header), gastronomie/restaurant, bar/lounge-bar, faq, archive. MVC pages/controllers/views.
- GAP: no instant live movie search endpoint; no IMDb data; no showtime edition labels (OV/OmU/OmeU/Hoerfilm/CC/4D);
  no fan-shop public page; news/events bilingual partial.

## 6. dev_and_test/credentials/*
- 00_README, 01_ldap_accounts.md (9 accounts, Personal#26/Admin#2026!, flat ou=groups), 02_app_accounts.md
  (local staff logins kasse/einlass/service/buchhaltung + cinewebadmin), 03_rbac_matrix.md, 04_seed_data.md,
  05_pos_simulation.md, credentials.json, env_test.example. GAP: must be rewritten for 60 roles/250 emp/
  super-admin/2 QA + zero local staff credentials.
- Stray: dev_and_test/backupdata_notauch/test_credentials_backup.md; dev_and_test/dev_and_test/simulations/
  pos_terminal_state.json (nested duplicate). Root test_credentials.md (599 ln, superseded by credentials/).

## 7. docs/project/topics/*
- 00_OPEN_TOPICS/{00_EXECUTION_PLAN.md (Rev71), Rev83_Unified_Luxury/, Rev84_CineHouse_Expansion/}.
- 99_undievinet/SPEC_rbac_roles_and_ldap.md (Rev71, 8 roles), SPEC_massive_seed_data_engine.md,
  SPEC_nextcloud_and_erp_integration.md, SPEC_test_data_blueprint_2000.md, SSO_AUTHENTIK_INTEGRATION_PLAN.md.
- docs/architecture/adr/{00_INDEX, ADR-Rev84-01..08}. docs/reference/finops/ledger.md. GAP: add Rev85 wave folder + ADRs + open-topics rows.

## 8. Files > 550 lines to SPLIT (Deliverable 2 requirement)
| File | Lines | Split target |
|---|---|---|
| app/assets/css/components.css | 1081 | components/{buttons,cards,forms,tables,modals,accordion}.css @import chain |
| app/views/admin_system.php | 853 | views/admin_system/{general,services,ldap,erp,mail,security}.php partials |
| dev_and_test/tes_seed/seed_synthetic.php | 801 | cli/seed_synthetic/{users,bookings,catalog,ledger}.php modules |
| app/includes/auth.php | 715 | includes/auth/{rbac,roles,permissions,guards,membership}.php (auth.php = loader) |
| app/api/index.php | 683 | api/v1/{router,films,bookings,snacks,news,...}.php endpoint modules |
| app/views/admin_ai.php | 565 | views/admin_ai/{chat,rag,knowledge,settings}.php partials |
| app/sql/cinehausdb.sql | 3218 | EXEMPT — mandated single guarded schema (AGENT.md §10, D-85-01). New blocks appended guarded. |

## 9. Legacy purge inventory (Deliverable 2 / spec §0) — detail in S1
credential stubs (root test_credentials.md, backupdata_notauch/), stray nested dev_and_test/dev_and_test/,
legacy SQL migrations (7 files), archive seed SQL 04-07 (reconcile vs CLI), local staff seeds (rework LDAP-only),
runtime artifacts (app/receipts/*.pdf, app/cache/pos_config.json+query/), superseded working plans
(root PLAN/TASKS/EXECUTION_PLAN/HANDOFF_CHECKLIST Rev80/84, docs/plans/PLAN_POS_MANAGEMENT_PROFILE_GUI.md)
-> archive to docs/archive/ with banner; NEVER delete docs/reference/status_history/.
