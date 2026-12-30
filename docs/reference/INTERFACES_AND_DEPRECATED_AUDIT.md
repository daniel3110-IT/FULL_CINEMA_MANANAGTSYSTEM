# INTERFACES_AND_DEPRECATED_AUDIT.md — Interface Map & Non-Destructive Legacy Inventory

> **Baseline:** Rev. 85 · measured 2026-12-24 · English. **STRICT RULE: nothing in this file has
> been or may be deleted by this audit.** Every legacy/dead candidate is listed for manual review
> with path, reason, risk and recommendation.

## 1. Interface map

### 1.1 Web interface (server-rendered)
Front controller `app/index.php`: `?seite=<route>` (96 enum cases, legacy alias map) →
`pages/` delegators → `controllers/` → `views/`. Guarded by RBAC (`seiten_recht_map`,
`requireRecht`), CSRF (`csrf_token`/`csrf_verify`), session login domains per app-mode.

### 1.2 REST API v1 — `app/api/index.php` (683 lines)
Auth `X-API-Token` (`KINO_API_TOKEN`), rate limit 300 req/min/IP, brute-force lockout,
error envelope `{error:{code,message}}` + legacy `{fehler,code}`. **29 case labels**:
`health`, `filme`, `film`, `archiv`/`archive`, `bar`, `gastronomie`, `saele`, `specials`,
`vouchers`, `vorstellungen`, `reservierungen`, `reservierung`, `ki_status`, `umsatz`, `lager`,
`zahlungen`, `rechnungen`, `mitglieder`, `security`, `icons`, `benutzer`, `ldap_gruppen`,
`ldap_benutzer`, `nc_dateien`, `nc_kalender`, `film_ratings`, `persoenlichkeiten` (+ `ki/status`).
Spec: `app/api/openapi.yaml`.

### 1.3 REST API v2 — `app/api/v2.php` (session auth, CSRF `X-CSRF-Token`, ownership checks)
Member: `members/{id}/loyalty` (+`/redeem`), `/tier`, `/digital-pass`, `/watchlist` (GET/POST/DELETE),
`/seat-preferences` (GET/POST/DELETE), `/journal` (GET/POST), `/stats`, `/recommendations`,
`/release-alerts`, `/profile` (POST). Group: `group-bookings` (POST/GET), `/{code}/status`,
`/join`, `/reserve-seats`, `/pay-share`. Specs: `app/api/v2_openapi.yaml`,
`docs/reference/openapi/cinehaus-api-v2.yaml`.

### 1.4 Internal service API — `app/api/internal.php` (12 GET, `X-Service-Token`)
`internal/v1/health` · `catalog/films` · `catalog/films/{id}` · `catalog/screenings` ·
`catalog/programme` · `booking/screening` · `booking/screenings` · `booking/occupied` ·
`member/profile` · `member/bookings` · `pos/showtimes` · `weather/current`.
Contract: `docs/reference/openapi/cinehaus-internal-api-v1.yaml`. Gateway client:
`app/includes/data_gateway.php` (`CINEHAUS_DATA_MODE=service`).

### 1.5 Other interfaces
| Interface | Location | Contract |
|---|---|---|
| Webhooks (out) | `Webhook`, `WebhookQueue`, `WebhookLog`; `dev_and_test/tes_seed/webhook_cron.php` (cron 5 min) | HMAC `KINO_WEBHOOK_SECRET`, retry queue |
| AI bridge | `includes/ai.php`, `llm_bridge.php`, `image_bridge.php`, `rag.php` | `app/contracts/ai_endpoint.json`; LM Studio `:1234` |
| LDAP/SSO | `ldap_client.php`, `auth_ldap.php`, `sso_bridge.php` (HMAC handoff), `sso_client.php`, Authentik OIDC | `integrations.json` flag `sso` |
| Nextcloud | `nextcloud_client.php` (OCS/DAV/CalDAV), `talk_client.php` | env secrets |
| ERP | `erp_client.php` (Dolibarr, Invoice Ninja), `cli/erp_sync.php` | `ServiceEndpoint` rows |
| Service hub (Rev. 85) | `integration_orchestrator.php`, `includes/sync/*_sync.php` | `ServiceIntegrationInstance`/`ServiceEndpoint`/`ServiceSyncLog` |
| Mail | `mail.php`, `MailOutbox`, `cli/mail_queue.php`, Stalwart | SMTP/API |
| POS payment | `pos_payment.php`, `pos_payment_client.php`, `pos_terminal_state.json` | card/cash outcome toggles (`ok|reject|timeout`) |
| Sim HTTP contract | `dev_and_test/services/sim_base/server.py` | `GET /health|/state`, `POST /event|/reset` |
| MQTT bus | mosquitto :1883 (ws :8096) | Dev/Test only |
| Container control | `cinema_containercontrol` ↔ docker; web `docker_client.php` read-only | registry v2 |
| JSON endpoint | `api_rev85` (movies_search, editions, fan-shop, hall-tech) | `?seite=api_rev85&action=…` |

## 2. Non-destructive legacy / dead-code inventory (manual review — DO NOT DELETE HERE)

| Candidate | Path | Reason | Risk if kept | Recommendation |
|---|---|---|---|---|
| Deprecated container page | `app/pages|controllers|views/admin_containers.php` + route `admin_containers` | Rev. 58: no nav entry, read-only | low — compat route | keep route, review removal in a future slice |
| Legacy GUI shim | `dev_and_test/tools_dev/cinehaus_control_gui.py` (35 lines) | forwarding shim to standalone package | none | keep (CLI contract) |
| Legacy stack files | `tools_dev/stack_model.py`, `stack_executor.py`, `stack_registry.json`, `gui_tabs/` | still used by docker_proxy + web Sim Deck | none | keep until registry unification |
| Duplicated template tree | `docs/project/topics/09_Testing_QA_and_Operations/archive/rcode_capture-code-implementer/_project_projekt_manahmet tempalet/` (~60 files) | copy of `docs/templates/_project-templates/` | confusion | archive-review |
| Old flat suite | `docs/archive/flach/` (12 files) | Rev. 32 historical | stale facts | keep as archive (banner) |
| Old school docs | `docs/archive/legacy/` (`PLAN.md`, `LOADSHEET.md`, `UI_MODERNIZATION.md`) | 2017-era | stale | keep (banner, unmaintained) |
| Superseded architecture hub | `docs/archive/architecture_v2/` (17 files) | consolidated into `project/topics/` | contradictory facts | keep, banner; review later |
| Archived audits | `09_Testing_QA_and_Operations/archive/` (~260 files incl. rev39/42/P2/rev58 sets) | historical | size only | keep as archive |
| Superseded credential stubs | `docs/archive/superseded/rev85/credential_stubs/` (2 files, 599/575 lines) | archived Rev. 85 wave artefacts | stale (fictional) | keep archived |
| Legacy mocks | `dev_and_test/simulations/{paypal,stripe,credit_card,mail}` | superseded by consolidation plan (report 03) once migrated | none | keep until M5 |
| Old pytest cache | `.pytest_cache/` | generated | none (gitignored) | erase locally anytime |
| Legacy seed docblock | `dev_and_test/tes_seed/seed_all.php` header (5 seeders, German) | stale vs 10-seeder chain | misleading | fix in a code slice |
| Superseded wave plans | `docs/archive/superseded/rev85/plans/` (6 files) | superseded | none | keep |

## 3. Over-length files (350-line cap) — inventory

**Markdown (17 ≥350; active ones condensed in this audit, archives exempt):**
`docs/reference/status_history/current_state.md` (1076→rewritten) · `guidelines/SYSTEM_INFRASTRUCTURE.md`
(638) · `03_guides/GUIDE_Test_Environment.md` (608) · `guidelines/DESIGN_SYSTEM.md` (500) ·
`09_…/04_implementation_status_tracker.md` (465) · `guidelines/CODE_GUIDELINES.md` (419) ·
`archive/architecture_v2/02_data_model.md` (413) · `reference/status_history/development_history.md`
(398) · `01_Vision/05_topic_intake_queue.md` (373) · `_New_Topics.md` (361) · archives:
1119 · 1032 · 599 · 575 · 504 · 458 · 377.
**Code (>350, report-only — no edits in this audit):** `views/admin_system.php` 853 ·
`cli/seed_synthetic.php` 801 · `e2e/test_all_services_auth.py` 776 · `includes/auth.php` 731 ·
`api/index.php` 683 · `test_rev83_static.py` 651 · `views/admin_ai.php` 565 ·
`controllers/admin_films.php` 521 · `includes/ldap_client.php` 497 · `app/index.php` 482 ·
`tools/fetch_posters.php` 478 · `controllers/seats.php` 464 · `tools/generate_sql_seeds.py` 450 ·
`includes/ai.php` 443 · `cli/seed_members_expanded.php` 441 · `controllers/admin_system.php` 435 ·
`cli/seed_bulk.php` 433 · `includes/image_bridge.php` 431 · `controllers/admin_accounting.php` 409 ·
`cli/seed_test_data.php` 407 · `tools_dev/stack_executor.py` 401 · `includes/mail.php` 375 ·
`php_lint_fallback.py` 366 · `includes/admin_panel_shell.php` 357.

## 4. Broken paths / link defects found

| Defect | Where | Correct target |
|---|---|---|
| `99_Unsort/` links | `README.md`, `docs/README.md`, `project/topics/README.md` | folder is `99_undievinet/` |
| `docs/01_project_open_topics/…` | `AGENT.md:53` | `docs/project/topics/…` |
| `docs/SYSTEM_INVENTORY.md` missing | `AGENT.md §12.1`, `PROJECT_PROFILE.yaml` | file absent — pointer corrected |
| root `roles/` missing | `README.md` repo tree | roles live in `docs/templates/roles/` |
| `02_saas_multi_tenancy.md` missing | `project/topics/README.md` | multi-tenancy removed Rev. 57 |
| `docker-compose.apps.yml` at root | `AGENT.md` Rev. 83 note | `dev_and_test/docker_containers/docker-compose.apps.yml` |
| pos-simulator build path | `docker_containers/docker-compose.yml:439` | `../simulations/services/pos_payment_simulator` |

Corrections applied to the docs in this audit; code/compose fixes are proposed in
`docs/reference/deepdrift_reports/04_Bugs_Errors_and_Performance_Optimization.md`.

