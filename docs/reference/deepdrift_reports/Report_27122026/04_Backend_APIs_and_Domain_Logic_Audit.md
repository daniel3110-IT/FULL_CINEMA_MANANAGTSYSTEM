# 04 — Backend, APIs & Domain Logic Audit

> **Wave:** Deepdrift Audit · **Date:** 2026-12-27 · **Baseline:** Rev. 107 (measured) · **Tier:** T3 · **Language:** English.
> **Scope:** every route, controller, middleware, validation rule, error handler, worker, and the cinema domain logic (movies, halls, seat maps, showtimes, dynamic pricing, reservations, ticketing, POS/concessions). No code changes.

## 1. Routing architecture (verified)

| Element | Measured | Evidence |
|---|---|---|
| Route enum `Seite` | **112 cases** (59 `admin_*` + 53 public/JSON/control/member) | `app/index.php:38-334` |
| Legacy alias map (`$altRouten`) | **47 entries** (German route names, `restaurant`, `lounge-bar`, `mein_konto`, …) | `app/index.php:342-382` |
| Admin shell routes | **53 entries** (`$adminShellRoutes`) | `app/index.php:535-581` |
| Route guard | central `route_guard($roh)` before any output | `app/index.php:399-401` |
| App-mode allowlist | `modus_erlaubt_route()` | `app/index.php:392-394`; `app/includes/app_mode.php:89-96` |
| Cache policy | `no-store` on admin/management routes | `app/index.php:407-411` |
| Output buffering | `ob_start()` before dispatch (redirect safety) | `app/index.php:418` |
| Page dispatch | `include pages/{route}.php` (404 fallback) | `app/index.php:588-597` |
| MVC split (Rev. 45) | **97 of 112** pages delegate to `app/controllers/` (96 controllers, 121 views); 15 pages remain one-file legacy | `grep -rl 'controllers/' app/pages | wc -l` = 97 |

**Finding BE-01 (LOW):** 15 of 112 pages are still legacy direct pages (no controller delegation) — list them with `comm` against the 97 delegators and migrate opportunistically (H-1 migration, `AGENT.md:33`).

## 2. Early-exit dispatch (non-layout endpoints, in order)

| Dispatch | Route(s) | Include | Evidence |
|---|---|---|---|
| Logout | `logout` | `pages/logout.php` | `app/index.php:421-423` |
| AI chat JSON | `chat_status`, `chat_send`, `chat_kontakt`, `chat_vorschlaege` | `pages/chat_endpoint.php` | `:426-430` |
| Mgmt AI chat JSON | `chat_mgmt_send`, `chat_mgmt_status` | `pages/chat_mgmt_endpoint.php` | `:434-437` |
| LDAP SSO bridge | `sso` | `pages/sso.php` | `:440-443` |
| Authentik OIDC callback | `sso_callback` | `pages/sso_callback.php` | `:446-449` |
| POS JSON API | `admin_pos` + `?api` | `pages/admin_pos_api.php` | `:453-456` |
| Accounting CSV | `admin_accounting` + `?csv`/`?export` | `pages/admin_accounting.php` | `:461-464` |
| Statistics CSV | `admin_statistics` + `?csv` | `pages/admin_statistics.php` | `:467-470` |
| Profile modal (AJAX HTML) | `employee_profile` + `?modal` | `pages/employee_profile_modal.php` | `:474-477` |
| Sim containers JSON | `admin_sim_containers` + `?api` | `pages/admin_sim_containers_api.php` | `:482-485` |
| News RSS (XML) | `news_rss` | `pages/news_rss.php` | `:488-491` |
| Public display API (JSON, zero-auth) | `api_public_display` | `pages/api_public_display.php` | `:494-497` |
| Kiosk display shell | `display` | `pages/display.php` | `:501-504` |
| Signage JSON API | `admin_signage` + `?api` | `pages/admin_signage_api.php` | `:507-510` |
| Craft generator JSON | `admin_craft` | `pages/admin_craft_api.php` | `:513-516` |

## 3. API surfaces

### 3.1 REST API v1 — `app/api/index.php` (683 lines, 29 case labels)

| Aspect | Implementation | Evidence |
|---|---|---|
| Auth | `X-API-Token` header only; `hash_equals` against env `KINO_API_TOKEN` (name via `api_token_env` config) | `:140-161` |
| Query token | rejected with `query_token_deprecated` (logged, no lockout inflation) | `:153-160` |
| Lockout | 10 failed tokens / 15 min sliding window → 429 + `Retry-After: 900` | `:80-82,92-116,135-138,165-173` |
| Rate limit | 300 req/min/IP via `api_access_logs` | `:204-218` |
| Method guard | GET-only; all others → 405 | `:229-231` |
| Error envelope | `{error:{code,message}}` + legacy `{fehler,code}` | `:58-65` |
| Audit | `api_audit()` writes `audit_log` with NULL member | `:119-128` |
| Endpoints (29) | `''`/`health`, `filme`, `film`, `archiv`/`archive`, `bar`, `gastronomie`, `saele`, `specials`, `vouchers`, `vorstellungen`, `reservierungen`, `reservierung`, `ki_status`, `umsatz`, `lager`, `zahlungen`, `rechnungen`, `mitglieder`, `security`, `icons`, `benutzer`, `ldap_gruppen`, `ldap_benutzer`, `nc_dateien`, `nc_kalender`, `film_ratings`, `persoenlichkeiten` | `:234-664` |
| Path variants | `/v1/archiv/{reihe}`, `/v1/reservierung/{id}`, `/v1/ki/status` normalised | `:184-200` |
| Date validation | `api_datum()` strict `Y-m-d` (else default) | `:221-226` |

### 3.2 REST API v2 — `app/api/v2.php` (253 lines, session API)

- Auth: session cookie; **active CineClub membership required** (`hat_aktive_mitgliedschaft`, `:79-81`).
- CSRF: every POST/DELETE needs `X-CSRF-Token` or body `csrf_token` (`:97-100`).
- Ownership: `{id}` must equal session user (docblock `:13-14`) — server-side truth.
- Envelope: success JSON object; error `{error:{code,message}}` (`:39-43`).
- Spec: `app/api/v2_openapi.yaml` (398 lines) + `docs/reference/openapi/cinehaus-api-v2.yaml`.

### 3.3 Internal service API — `app/api/internal.php` (311 lines)

- Token store: `CINEHAUS_SERVICE_TOKENS` (`name:token` pairs; tokens ≥ 16 chars) (`:43-57`).
- Fail closed: 503 when unconfigured (`:63-65`), 401 on missing/bad token (`:66-76`).
- Container gate: served only in mode `api` or `all` (`:80-82`).
- Contract: `docs/reference/openapi/cinehaus-internal-api-v1.yaml`; consumer `app/includes/data_gateway.php`.
- **Finding BE-02 (MEDIUM):** v1 exposes `mitglieder` and `benutzer` endpoints (personal data) behind the single static token (`:528-588`) — see report 06 SEC-03 for scoped-token recommendation.

### 3.4 AI API — `app/api/ai.php` (206 lines)

Bridge endpoint for the chat widget (`app/includes/llm_bridge.php`, `ai.php` include 456 lines); provider chain in `.env.example:107-115`.

## 4. Web middleware chain (verified order, `app/index.php`)

1. `require db.php / integrations.php / auth.php / app_mode.php / i18n.php / security.php` (`:14-19`)
2. `sec_heads_anwenden()` — security headers before any output (`:20`)
3. `session_start_secure()` (`:23`)
4. `?sprache=` PRG language switch (`:27-35`)
5. alias map → enum `tryFrom` → app-mode allowlist (`:383-394`)
6. `route_guard($roh)` — central RBAC guard (`:399-401`)
7. Cache-Control for admin routes (`:407-411`)
8. HTTP status + title (`:413-414`), `ob_start()` (`:418`)
9. Early-exit endpoints (§2) or layout+page dispatch (`:584-597`)
10. `footer.php` (`:599`)

## 5. RBAC enforcement points

| Mechanism | Location | Measured usage |
|---|---|---|
| `seiten_recht_map()` | `app/includes/auth.php` (route → permission key map) | **67** entries (incl. `pricing.manage`, `loyalty.manage`, `webhooks.manage`, `tickets.scan`, `sso.manage`, `erp.manage`, `restaurant.manage`, `bar.manage`, `floors.view`, `talk.use`, `ai.manage`, `system.manage`, `cinema_control`, `iam.manage`, `services.manage`, `fanshop.manage`, `templates.manage`, `halltech.manage`, `imdb.manage`) |
| `hat_recht()` | `app/includes/auth.php:496` | permission union incl. department permissions (`roles ∪ departments`, `:472-482`) |
| `route_guard()` | `app/includes/auth.php:605` | fail-closed on unknown `admin_*` routes |
| `requireRecht()` | across app | **16** call sites |
| `requireRolle()` | across app | **59** call sites |
| Role ladder | `kunde` ⊂ `mitarbeiter` ⊂ `mgmt` (`ROLE_USER/EMPLOYEE/ADMIN`) | `app/includes/auth.php:24-36` |
| Kiosk lockdown | `kiosk_routen()` allowlist | `app/includes/app_mode.php:99-102` |

**Finding BE-03 (HIGH):** `auth.php` (820 lines) mixes session bootstrap, password/role helpers, RBAC map, permission union and route guards — split before extending (see reports 02/08).

## 6. Cinema domain logic inventory (verified by files + routes)

| Domain | Backend assets | Notes |
|---|---|---|
| Movies & archive | `controllers/admin_films.php` (521 lines), `includes/archive_filters.php`, `includes/personalities.php`, API `film`/`filme`/`archiv` | soft-delete `films.is_active` (`schema:45`) |
| Halls & seat maps | `includes/seating_legend.php`, `controllers/seats.php` (465 lines), `halls`/`seats`/`seat_classes` | hall types gross/klein/imax/lounge/club (`schema:177`) |
| Showtimes | `controllers/admin_schedule.php` (365 lines), `includes/schedule_generator.php`, `schedule_helpers.php`, CLI `seed_schedule_1year.php` | 1-year schedule generation exists |
| Seat holds | `includes/seats_lock.php` (`seat_locks`), 5-min holds (`AGENT.md:53`) | API `saele` reads seats |
| Dynamic pricing | `includes/pricing_rules.php` (`pricing_rules`), `admin_pricing_rules` route (`index.php:138`) | only via `dynamischen_preis_berechnen()` (`AGENT.md:168`) |
| Reservations & tickets | `includes/qr_ticket.php` (HMAC via `KINO_SECRET_KEY`), `admin_scan` (`index.php:144`, `tickets.scan`), `reservation_items`/`reservation_seats` | v1 `reservierungen`/`reservierung` endpoints |
| Loyalty | `includes/loyalty.php` (`loyalty_points`, `loyalty_tiers`, `loyalty_rewards`, `member_rewards`), `admin_loyalty` (`:139`) | grants via `punkte_gutschrift()` |
| POS / box office | `includes/pos_*.php` (8 files), `pages/admin_pos_api.php`, `pos_sessions`/`pos_transactions`/`pos_payments` | standalone views, no nav (`index.php:524-526`) |
| Concessions / gastronomy | `includes/pos_snacks.php`, `pos_shop.php`, `gastro_catalog.php` (352 lines), `gastronomy.php`, `dolibarr_gastro.php`; `menu_items`/`menu_plans`/`bar_drinks`/`bar_preorders` | v1 `gastronomie`/`bar`/`lager` endpoints |
| Member center / group booking | `includes/member_center.php`, `member_actions.php`, `group_booking.php`, API v2 | active-membership gate (`v2.php:79-81`) |
| Signage & craft | `pages/display.php`, `api_public_display.php`, `admin_signage_api.php`, `admin_craft_api.php`, `includes/craft_engine.php` | Rev. 107 |
| Webhooks | `includes/webhooks.php` + `cli/webhook_cron.php` | retry queue |
| IAM sync | `includes/iam_sync_lib.php`, `integration_orchestrator.php`, `includes/sync/` dir | Rev. 85 |
| Accounting & time | `includes/accounting_overview.php`, `time_tracking.php`, `payroll_rules.php`, `tax_calculator.php` | CSV exports via early-exits |

## 7. Validation & error-handling patterns

| Pattern | Evidence | Status |
|---|---|---|
| Prepared statements everywhere (`?` placeholders) | e.g. `app/api/index.php:256-261,384-393`; `app/db.php:7-11` | ✅ |
| No `die()` in `app/` | `grep -rn 'die(' app` → 0 hits | ✅ |
| Generic user-facing DB error | `app/db.php:31-38` | ✅ |
| Strict input checks | `filter_var(..., FILTER_VALIDATE_INT)` (`api/index.php:251,419-423`); `api_datum()` (`:221-226`) | ✅ |
| CSRF on web forms + API v2 | `csrf_verify()` (`db.php:65-74`); `v2.php:97-100` | ✅ |
| Static API error messages (no detail leak) | `api_fehler()` `api/index.php:58-65` | ✅ |
| 3 duplicated JSON envelope helpers | `api_out`/`api_fehler` (`api/index.php:31-65`); `v2_out`/`v2_fehler` (`v2.php:32-43`); `internal_out`/`internal_fehler` (`internal.php:26-37`) | see report 08 |

## 8. Background workers & cron entry points

| Worker | File | Schedule |
|---|---|---|
| Webhook delivery + retry | `app/cli/webhook_cron.php` | cron every 5 min (`AGENT.md:96`) |
| Mail queue | `app/cli/mail_queue.php` | operator cron |
| ERP sync | `app/cli/erp_sync.php` | manual/cron |
| NC sync | `app/cli/nc_calendar_sync.php`, `nc_deck_sync.php` | manual/cron |
| Prune | `app/cli/prune.php` | manual |
| Signage control | `app/cli/signage_ctl.php` | manual |

**Finding BE-04 (LOW):** no crontab/systemd sample ships in-repo for the 6 CLI workers — add a documented example to `docs/guides/operations/`.

## 9. Findings register

| ID | Sev | Finding | Evidence | Fix |
|---|---|---|---|---|
| BE-01 | LOW | 15 legacy direct pages without controller delegation | 97/112 delegators | migrate opportunistically (H-1) |
| BE-02 | MEDIUM | v1 personal-data endpoints behind one static token | `app/api/index.php:528-588` | scoped tokens (report 06) |
| BE-03 | HIGH | `auth.php` 820-line hotspot | `app/includes/auth.php:472-482,496,605` | split by responsibility |
| BE-04 | LOW | No in-repo cron samples for 6 CLI workers | `app/cli/` | add to `docs/guides/operations/` |
| BE-05 | MEDIUM | `api/index.php` 683 lines — 29 handlers in one switch | `app/api/index.php:233-664` | extract per-domain handler includes |
| BE-06 | MEDIUM | 3 near-identical JSON envelope helpers | `api/index.php:31-65`; `v2.php:32-43`; `internal.php:26-37` | shared `includes/api_envelope.php` |
| BE-07 | LOW | Lockout/rate constants documented twice (code + AGENT.md) | `api/index.php:80-82` vs `AGENT.md:37` | keep code as single source |
