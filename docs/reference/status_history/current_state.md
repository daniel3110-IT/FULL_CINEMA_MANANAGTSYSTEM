# current_state.md — CINEHAUS project status (Rev. 85 baseline, 2026-12-24)

> **Deepdrift rewrite (2026-12-24).** The historic takeover log (Rev. 11–46, formerly 1076 lines)
> is condensed into this pointer page. Episode history: `development_history.md`; wave status:
> `../project/topics/OPEN_TOPICS_STATUS.md` + `../project/topics/IMPLEMENTATION_STATUS.md`;
> audit reports: `../reference/deepdrift_reports/01…06`; measured system map: repo root
> `SYSTEM_OVERVIEW_AND_SITEMAP.md`.

## 1. Snapshot (measured 2026-12-24)

| Fact | Value |
|---|---|
| Stack | PHP 8.5 (Apache mod_php, pdo_mysql, ldap, intl) · MariaDB 11.4 (`cinemagsys`) · vanilla JS/CSS, no framework/bundler/CDN |
| Enum routes (`app/index.php`) | **96** case labels + legacy alias map |
| DB tables (`app/sql/cinehausdb.sql`) | **89** (single idempotent file, root import; app user DML-only) |
| API surfaces | v1 (token, 29 labels) · v2 (session+CSRF, 21+ routes) · internal v1 (12 GET, service tokens) |
| CLI scripts | 38 (`install_clean.php`, `seed_all.php` 10-chain, `seed_rev85.php`, `seed_massive.php`, …) |
| Pages / includes | 93 pages · ~85 controllers · ~80 views · 93 includes |
| Containers (registry v2) | **63** targets (Core 17 · Management 10 · Simulation 36) |
| Simulation services (measured) | **38** = 33 sim fleet + pos-simulator + 4 host mocks |
| Tests | 530 unittest green (2026-12-24); `smoke.sh` 47/49 (2 known seat-data deviations = client decision) |
| Git | last commits: `38697c4` "rebuile core, rename project" + initial; 17 modified + 3 untracked files pending a manual commit (agents never write Git) |

## 2. Feature state (Rev. 85)

**Implemented:** public website + seat booking (`Sitzsperre`, QR `Reservierung.QrHash`, dynamic
pricing `Preisregel`), standalone POS workspace (sessions/transactions/receipts, payment
simulation state), member area (loyalty/tiers/watchlist/seat prefs/journal/group booking),
55 admin/management routes (RBAC-guarded), gastronomy/bar/floors (Rev. 84), fanshop + IMDb +
organizations + hall-tech + document templates + IAM/services (Rev. 85), webhooks (HMAC + retry,
cron CLI), AI/RAG bridge (LM Studio), 5-container split (Rev. 83) with data gateway (transitional
`direct`), 63-target ContainerControl GUI + web `cinema_control` Sim Deck, 38-service simulation
mesh.

**Switchable integrations:** LDAP (osixia + phpLDAPadmin), Nextcloud 35 + PG16 + Redis +
Collabora, Stalwart mail, Authentik SSO (server/worker/PG/Redis), Dolibarr + Invoice Ninja on a
dedicated `erp-db`, MQTT bus, Dozzle, pos-simulator + 4 host mocks (flags: `integrations.json`
→ `CINEHAUS_INTEGRATION_*` → OFF).

## 3. Rev. 83–85 status

| Wave | State |
|---|---|
| Rev. 83 (luxury UI, MariaDB isolation, 5-container split) | implemented; S16 data-gateway lockdown open (`CINEHAUS_DATA_MODE=direct`) |
| Rev. 84 (CineHouse expansion) | implemented (`09_COMPLETION_REPORT.md`) |
| Rev. 85 ContainerControl standalone | completed (`03_completion_report.md`, 530 tests green) |
| Rev. 85 IAM/i18n/multi-instance hub | **code landed** (12 tables, 9 routes, `seed_rev85/` 7 modules, permission union `auth.php:419`, orchestrator + sync services, 6 service instances seeded); wave docs synced 2026-12-24 by this audit |
| Rev. 91 cinemagsys rename | done: DB `cinemagsys`, English schema (tables/columns/indexes/constraints), `Benutzer`→`members` (`member_id`), `cinemagsys-*` containers/volumes/network — docs in `../project/topics/10_cinemagsys_schema_migration/` |
| Rev. 92 LDAP role consolidation | done: 60 → 16 consolidated roles (`ou=roles`), legacy `ou=groups` tier (10 groups) removed, QA seed bug fixed; SQL `roles`/`role_permissions`, NC provisioning + auth checks updated — wave docs in `../project/topics/00_OPEN_TOPICS/Rev92_LDAP_Role_Consolidation/` |
| Rev. 93 Website-Admin RBAC docs + main test account seed | done (2026-12-25): ADR-Rev83-02 revised (Website-Admin follows RBAC — `mgmt` / mapped permission; `cinewebadmin` optional, no longer required), credentials + prod runbook aligned; main test account `Test` / `test@example.org` = active CineClub member (year, Platinum, 999999 points) |
| Rev. 104 Home/Program/Gallery redesign (2026-12-27) | implemented: programme date window `?tage=7\|14\|30` (default 14 d — HTML 34.7 MB → 1.33 MB, 1,818 → 15 day accordions), home premiere slot preview capped at 6 (+N link — 1.05 MB → 92 KB), Tier-1 posters for `Life`/`Parasite` (`app/tools/generate_extra_posters.py`), 8 gallery artworks (`app/tools/generate_gallery_art.py`), gallery lightbox hook (`gallery_lightbox.js`), `program.css` typography (sticky day headers, time badges, hall chips); `php_lint_fallback` + curl smoke green, code_audit no new findings; host gates (php/docker) UNVERIFIED |

## 4. Open items (from the Deepdrift audit)

1. **P0 bugs:** pos-simulator build path (`docker_containers/docker-compose.yml:439`), public app-mode
   allowlist gaps (`fanshop`, `api_rev85`, `sso`, `sso_callback`), root prod `mariadb:11` unpinned.
2. **P1:** dual container registries (55 vs 63), a11y label mismatch, `seed_all.php` docblock.
3. **P2:** S16 data-gateway rollout (UI containers still `direct` with DB creds), prod preflight
   must reject dev-default secrets (ERP/IN/Dolibarr).
4. **P3:** simulation consolidation 38 → 6 `fcms-sim-*` (report 03).
5. **P4:** Unified Simulation Control Center + UI/UX upgrades (report 05).
6. **P5:** prod hardening & checksummed handover.
Granular P0–P5 timeline (W/D/H/M/S): `../reference/deepdrift_reports/06_Testing_Granular_Timeline_and_Action_Plan.md`.
Known non-issues: the 2 smoke seat-data deviations must NOT be "fixed" without a client decision.

## 5. Verification posture (honest)

- 530 unittest green per the Rev. 85 CC report; static suites (`verify_rev59_61/63/64/83/84.sh`)
  run on a host with php/docker/mariadb.
- On the audit workstation the terminal shell integration is unreliable and php/docker are absent
  as gates — runtime checks stay **UNVERIFIED (host gate)** until run on the Dev host.
- This audit was docs-only: no code, compose, or schema changes; no deletions; no Git writes.

## 6. Where to look next

- Feature catalogue (grouped: features · simulations · dev · prod): `../../FEATURES.md`
- System map & sitemap: `../../SYSTEM_OVERVIEW_AND_SITEMAP.md`
- Docker/infra & sim blueprint: `../../DOCKER_AND_INFRASTRUCTURE.md`
- Dev/Test/Prod operations & data reset: `../../SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md`
- Interfaces & legacy inventory: `../../INTERFACES_AND_DEPRECATED_AUDIT.md`
- Audit reports: `../reference/deepdrift_reports/` · guidelines: `../guidelines/GUIDELINES.md`
- Historic takeover diagnosis (LM Studio embedding HTTP 400 root cause, Rev. 11): archived via
  `../archive/README.md` and git history.
