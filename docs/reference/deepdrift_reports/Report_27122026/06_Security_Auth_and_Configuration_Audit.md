# 06 — Security, Auth & Configuration Audit

> **Wave:** Deepdrift Audit · **Date:** 2026-12-27 · **Baseline:** Rev. 107 (measured) · **Tier:** T3 · **Language:** English.
> **Scope:** authentication/authorization flows, RBAC, `.env` variables, hardcoded secrets/URLs, input sanitization, CORS/security headers. No code changes.

## 1. Authentication flows (verified)

| Flow | Implementation | Evidence |
|---|---|---|
| Password login | `password_hash()` argon2id (fallback `PASSWORD_DEFAULT`) | `app/includes/auth.php:9` |
| Login rate limit | 5 failed attempts per email / 15 min → lockout | `app/includes/auth.php:12`; `login_attempts` table |
| Session bootstrap | `session_start_secure()` — httponly, SameSite=Lax, 4 h persistence (Rev. 97) | `app/includes/auth.php:74-80`; `app/index.php:23` |
| Session ID rotation | `session_regenerate_id(true)` after login | `app/includes/auth.php:11` |
| Secure-cookie flag | `session_cookie_secure()`: `KINO_SECURE_COOKIES` 1/0 else protocol auto-detect incl. `X-Forwarded-Proto` | `app/includes/auth.php:43-71` |
| Break-glass admin | local argon2id hash (`AuthQuelle='lokal'`); LDAP accounts `PassHash='!ldap'` (no local fallback) | `docs/architecture/guidelines/ARCHITECTURE.md:69` |
| LDAP | `includes/auth_ldap.php`, `ldap_client.php` (633 lines), `ldap_config.php` | `AGENT.md:60` |
| SSO bridge | `sso` endpoint (`app/index.php:440-443`), HMAC secret `CINEHAUS_SSO_SECRET` | `.env.example:52-58` |
| Authentik OIDC callback | `sso_callback` (`app/index.php:446-449`), `includes/sso_client.php`, `sso_endpoints.php` | `app/index.php:159-162` |
| Kiosk sessions | POS/kiosk modes restrict session reach to `kiosk_routen()` | `app/includes/app_mode.php:99-102` |
| API v1 auth | `X-API-Token` header only (`hash_equals`); query token rejected | `app/api/index.php:149-161` |
| API v2 auth | session cookie + active CineClub membership gate | `app/api/v2.php:72-81` |
| Internal API auth | `X-Service-Token` (≥16 chars), fail closed 503/401 | `app/api/internal.php:43-76` |

## 2. Authorization & RBAC (verified)

| Control | Behaviour | Evidence |
|---|---|---|
| Role ladder | `kunde` (USER) ⊂ `mitarbeiter` (EMPLOYEE) ⊂ `mgmt` (ADMIN) constants | `app/includes/auth.php:24-36` |
| Route→permission map | `seiten_recht_map()` — **67 entries** incl. `pricing.manage`, `loyalty.manage`, `webhooks.manage`, `tickets.scan`, `sso.manage`, `erp.manage`, `restaurant.manage`, `bar.manage`, `floors.view`, `talk.use`, `ai.manage`, `system.manage`, `iam.manage`, `services.manage`, `fanshop.manage`, `templates.manage`, `halltech.manage`, `imdb.manage` | `app/includes/auth.php` (map block) |
| Permission check | `hat_recht()` (auth.php:496) with union of role + **department** permissions (`roles ∪ departments`) | `app/includes/auth.php:472-482` |
| Central guard | `route_guard($route)` fail-closed for unknown `admin_*` routes | `app/includes/auth.php:605`; `app/index.php:399-401` |
| Usage | `requireRecht()` 16 call sites; `requireRolle()` 59 call sites | repo grep |
| App-mode isolation | route allowlists per container mode (`public`/`admin`/`pos`/`control`/`api`/`kiosk_display`) | `app/includes/app_mode.php:36-96` |
| Website-admin identity | `KINO_WEBADMIN_LOGIN`/`KINO_WEBADMIN_PASSWORD` (ADR-Rev83-02 revised Rev. 93: RBAC-gated) | `.env.example:63-67`; `docs/README.md:192-195` |
| Membership visibility | staff never sees membership CTAs (governance rule) | `AGENT.md:157` |

**Finding SEC-11 (MEDIUM):** the permission engine lives in the 820-line `auth.php` — a single edit here can affect every route guard. Fix: split (`includes/auth/{rbac,guards,roles}.php`) and add a static test pinning the 67-entry map count.

## 3. Sessions & cookies

- Cookie lifetime = session GC 4 h (rev 97 comment in `app/includes/auth.php:79-80`); inactivity timeout beyond that handled by session GC.
- `session_cookie_secure()` default = automatic HTTPS detection (proxy-aware) — `KINO_SECURE_COOKIES` lets prod force `1` (`.env.example:40-44`).

## 4. Secrets & configuration

| Aspect | Status | Evidence |
|---|---|---|
| Secret source | `.env` only; loader in `config.php` (`getenv` precedence) | `app/config.php:18-32`; `AGENT.md:69` |
| `.env` gitignored | yes | `.gitignore:20` |
| Local `.env` on disk | present (1,837 bytes, gitignored — expected) | repo root listing |
| Template | `.env.example` (~60 vars: DB, admin install, root DSN, tokens, SSO, app-mode, service tokens, ERP, AI, simulators, URLs, payments) | `.env.example:17-186` |
| AI key encryption | `KINO_SECRET_KEY` (openssl rand -hex 32) encrypts admin-stored provider keys | `.env.example:100-105` |
| QR e-ticket HMAC | `KINO_SECRET_KEY`, fail-closed | `AGENT.md:111` |
| Env usage in code | ~45 distinct `getenv('…')` keys measured (`KINO_DB_*`, `CINEHAUS_*`, `LDAP_*`, `DOCKER_PROXY_*`, payment keys, …) | grep counts |
| Hardcoded secrets scan | no password literals found in reviewed app code; dev defaults only in `.env.example` (`KINO_DB_ROOT_PASS=changeme-root-local` at `:35`) | `.env.example:34-35` |
| Fictional credentials | `test_credentials.md` is **missing** at repo root although docs link it (`docs/README.md:131`; `AGENT.md:69`) | repo listing |

## 5. Input sanitization (verified patterns)

| Vector | Control | Evidence |
|---|---|---|
| SQL | prepared statements with `?` placeholders only; `EMULATE_PREPARES=false` | `app/db.php:7-11,29`; `app/api/index.php:256-261` |
| XSS output | `e()` on every dynamic value (rule) | `app/db.php:47-50`; `docs/architecture/guidelines/CODING_GUIDELINES.md:74` |
| CSRF (web forms) | `csrf_token()` field + `csrf_verify()` | `app/db.php:53-74` |
| CSRF (API v2) | `X-CSRF-Token` header / body token for POST+DELETE | `app/api/v2.php:97-100` |
| Integer params | `filter_var(..., FILTER_VALIDATE_INT, min_range 1)` | `app/api/index.php:251,419-423` |
| Dates | strict `Y-m-d` round-trip validation (`api_datum`) | `app/api/index.php:221-226` |
| Uploads / paths | whitelist extension + `basename()` (rule) | `docs/architecture/guidelines/CODING_GUIDELINES.md:77` |
| SQL injection sample sweep | parameterised queries in all audited handlers (v1 endpoints) | `app/api/index.php` review |

## 6. Security headers & CORS

| Header | Default | Evidence |
|---|---|---|
| `X-Frame-Options: SAMEORIGIN` | ON | `app/includes/security.php:36` |
| `X-Content-Type-Options: nosniff` | ON | `:37` |
| `Referrer-Policy: strict-origin-when-cross-origin` | ON | `:38` |
| `Permissions-Policy: geolocation=(), camera=(), microphone=(), payment=()` | ON | `:39` |
| `Strict-Transport-Security` | **OFF by default** (admin switch `security_hsts_aktiv`) | `:59-62` |
| `Content-Security-Policy` | **OFF by default** (necessary: inline JS/CSS project-wide) | `:63-68` |
| Header suite gate | `security_headers_aktiv` default `'1'` | `:29-33` |
| CORS (ACAO) | none configured — API is token-based server-to-server by design; browsers cannot call cross-origin | `security.php` header set only |

**Finding SEC-01 (MEDIUM):** CSP default OFF because inline scripts/styles are everywhere — a real CSP needs a nonce rollout (Tier-1: add nonce to `sec_heads_anwenden()` + templates). Evidence: `app/includes/security.php:63-68`.
**Finding SEC-02 (LOW):** HSTS off by default — ensure the prod checklist enables `security_hsts_aktiv` (HTTPS only). Evidence: `security.php:59-62`.

## 7. API security posture (summary)

| Control | v1 (`api/index.php`) | v2 (`api/v2.php`) | internal (`api/internal.php`) |
|---|---|---|---|
| Credential | single env token (`KINO_API_TOKEN`) | session cookie | per-service tokens (`CINEHAUS_SERVICE_TOKENS`) |
| Token scoping | **none** (all 29 endpoints share the token) | session-scoped (`{id}` = session user) | caller name known (`internal_autorisieren()`), no per-endpoint ACL |
| Brute-force lockout | 10 fails / 15 min / IP → 429 + `Retry-After: 900` | n/a (session) | 401 only |
| Rate limit | 300 req/min/IP | none | none |
| Transport of credentials | header only (query rejected) | cookie | header |
| Method restriction | GET-only | GET/POST/DELETE (+CSRF) | path-based |
| Error envelope | `{error,fehler,code}` | `{error:{code,message}}` | `{error:{code,message}}` |

**Finding SEC-03 (MEDIUM):** v1's single static token unlocks personal-data endpoints (`mitglieder` `app/api/index.php:528`, `benutzer` `:577`) — anyone with the token reads PII. Fix: per-consumer tokens with endpoint scope, token rotation support, and a GDPR note on those endpoints (docblock `:19-20`).
**Finding SEC-08 (LOW):** zero-auth public surfaces exist by design — `display`, `api_public_display`, `news_rss` (`app/includes/app_mode.php:58-61`) — confirm host-level rate limiting/CORS expectations for the `kiosk_display` container in production docs (UNVERIFIED, host gate).

## 8. Findings register

| ID | Sev | Finding | Evidence | Fix |
|---|---|---|---|---|
| SEC-01 | MEDIUM | CSP default OFF; inline JS/CSS blocks a strict policy | `app/includes/security.php:63-68` | nonce-based CSP rollout |
| SEC-02 | LOW | HSTS default OFF | `security.php:59-62` | prod checklist sets `security_hsts_aktiv=1` |
| SEC-03 | MEDIUM | Single unscoped API v1 token incl. PII endpoints | `app/api/index.php:140-161,528,577` | scoped+rotatable tokens |
| SEC-04 | LOW | Dev-default root password in `.env.example` | `.env.example:35` (`changeme-root-local`) | prod preflight must reject known dev strings (carried over) |
| SEC-05 | MEDIUM | Dirty tree at audit incl. `auth.php`, `app_mode.php`, `index.php`, `cinehausdb.sql` | `git status --short` | human commit/verify before release handover |
| SEC-06 | INFO | Local `.env` on disk, correctly gitignored | `.gitignore:20` | none |
| SEC-07 | LOW | `test_credentials.md` referenced but missing | `docs/README.md:131`; `AGENT.md:69` | restore fictional list (pull from `docs/archive/superseded/rev85/credential_stubs/test_credentials.md`) |
| SEC-08 | LOW | Zero-auth endpoints (`display`, `api_public_display`, `news_rss`) by design | `app/includes/app_mode.php:58-61` | document host-level exposure + limits (UNVERIFIED) |
| SEC-09 | LOW | No CORS headers by design — browser clients limited to same-origin | `security.php` (header set) | document for partner integrations |
| SEC-10 | INFO | Localhost simulator defaults embedded in admin view values | `app/views/admin_system.php:442-455,569` | `service_url()` (ARCH-02) |
| SEC-11 | MEDIUM | 820-line `auth.php` centralises all authorization | `app/includes/auth.php:472-482,496,605` | split + pin map count with static test |
