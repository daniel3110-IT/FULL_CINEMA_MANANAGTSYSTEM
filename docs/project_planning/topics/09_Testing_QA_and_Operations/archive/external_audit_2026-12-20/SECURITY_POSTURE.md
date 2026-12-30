# SECURITY_POSTURE — External audit view (Rev. 56)

> **Status:** current · **Date:** 20 Dec 2026 · Detail: `docs/architecture/guidelines/SECURITY_AUDIT.md`

## 1. Authentication and authorization

| Control | State |
|---|---|
| Password hashing | argon2id (`password_hash`), fallback PASSWORD_DEFAULT |
| Session | CINEHAUSSESS httponly, SameSite=Lax, secure on HTTPS, 30 min idle timeout, ID regeneration |
| Login throttle | 5 failures / 15 min per identifier + IP window (20/IP) via `LoginVersuch` |
| LDAP | LDAP-first login; no local fallback after definitive LDAP rejection; break-glass local hash (`AuthQuelle` = lokal) |
| RBAC | 3-tier roles + 8 roles / 31+ permissions (`PersonalRolle`, `RolleRecht`, `MitarbeiterRolle`), central `route_guard()` fail-closed |
| Rev. 53-57 rights | `pricing.manage`, `loyalty.manage`, `webhooks.manage`, `tickets.scan` (mgmt-only today). `analytics.view`, `forecasting.view`, `tenant.manage`, `shifts.manage` were removed in Rev. 57. |

## 2. Input/output and API

- PDO prepared statements only; `e()` on output; CSRF token on every POST; `audit()` on writes.
- REST API: `X-API-Token` header only; `?token=` rejected since Rev. 53 with HTTP 401 `query_token_deprecated` (excluded from lockout counter); 300 req/min; brute-force lockout 10/15 min.
- AI-Concierge (`kino/api/ai.php`): per-IP limit `ai_rate_limit_pro_min` (default 60/min) + progressive 15-min lockout.
- Error envelope `{error:{code,message}}` (+ legacy `{fehler,code}`); detail stays in `error_log`.
- Tenant CSS overrides: removed in Rev. 57 (single-tenant deployment).

## 3. Transport and infrastructure

| Layer | Measure |
|---|---|
| App headers | XFO, nosniff, Referrer-Policy, Permissions-Policy (`kino/includes/security.php`); HSTS/CSP optional |
| DB rights | `cinehaus_app` DML only; DDL via root import only |
| Net | `ch_core` internal, DB unpublished, host ports bound to 127.0.0.1 |
| Docker | web app never touches docker socket; read-only proxy |
| Secrets | `.env` only; DB-stored API keys AES-256-GCM (`encgcm:`), legacy CBC readable |

## 4. Findings register (S-1..S-8)

| # | Finding | Status |
|---|---|---|
| S-1 | `.env` tracked in git history | Fixed Rev. 41 (untracked + rotated) |
| S-2 | `.gitignore` inline comments | Fixed Rev. 41 |
| S-3 | SQL dump with hashes tracked | Remove manually |
| S-4 | `kino/config.php` tracked (secret-free) | Documented |
| S-5 | LDAP_TLS=false (dev) | Dev only; TLS required in production |
| S-6 | fallback secrets in dev compose | use `:?` syntax |
| S-7 | secrets base64 fallback; legacy CBC | Hardened Rev. P2 (GCM) |
| S-8 | `?token=` query accepted | Fixed Rev. 53 (401 `query_token_deprecated`) |

## 5. Hardening delivered Rev. 53-56 (auditable themes)

| Rev. | Theme | Evidence pointers |
|---|---|---|
| 53 | Seat-hold race fix (`Sitzsperre`, 5 min); DECIMAL money; API query token rejection; hot-path indexes | `includes/seats_lock.php`, `controllers/seats.php`, `sql/cinehausdb.sql` guarded ALTERs |
| 54 | Guideline docs (SECURITY_AUDIT/TESTING_AND_QA/LANGUAGE_AND_RBAC_GOVERNANCE); 404 `ch-stack`; index `IDX_Reservierung_Status_GeaendertAm` | docs/architecture/guidelines, `kino/index.php` |
| 55 | Loyalty redemption (balance validated, `punkte_abzug`); TagesKPI analytics + AI forecast added here, removed in Rev. 57 | `controllers/seats.php` |
| 56 | Tenant CSS overrides + shift flow added here, removed in Rev. 57 (single-tenant cleanup) | — |

## 6. Open risks (for the auditor)

1. ~~No tenant data isolation yet~~ — multi-tenancy removed in Rev. 57; single-tenant deployment only.
2. Inline styles limit CSP (`unsafe-inline` needed).
3. Log tables (`ApiZugriff`, `LoginVersuch`, `ChatNachricht`, `AenderungsLog`) grow; pruning depends on cron (`cli/prune.php` covers selected tables).
4. WOFF2 font subset pending (TTF 520 KB still served).
5. ~~`Reservierung.ID_Schicht` added but not yet populated~~ — shift column removed in Rev. 57.
