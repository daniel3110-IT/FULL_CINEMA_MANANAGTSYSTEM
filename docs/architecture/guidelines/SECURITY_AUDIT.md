# SECURITY_AUDIT.md — Security baseline and hardening checklist (Rev. 54)

> **Status:** implemented · **Source of truth for:** security controls and findings register · 20.12.2026
> Related: [`CODING_GUIDELINES.md`](CODING_GUIDELINES.md) §6 · [`SYSTEM_INFRASTRUCTURE.md`](SYSTEM_INFRASTRUCTURE.md) §5 · [`../flach/SECURITY_AUDIT.md`](../../archive/flach/SECURITY_AUDIT.md) (Rev. 32 reference)

## 1. Authentication and session controls

| Control | Implementation | File |
|---|---|---|
| Password hashing | `password_hash()` with `PASSWORD_ARGON2ID` (fallback `PASSWORD_DEFAULT`) | `app/includes/auth.php` |
| Session cookie | `CINEHAUSSESS`, httponly, SameSite=Lax, secure on HTTPS (proxy-aware) | `app/includes/auth.php` |
| Inactivity timeout | 30 minutes, then `session_unset()` + ID regeneration | `app/includes/auth.php` |
| Login throttling | 5 failed attempts per identifier in 15 minutes (`LoginVersuch`) | `app/includes/auth.php` |
| Session fixation | `session_regenerate_id(true)` after login | `app/includes/auth.php` |
| LDAP login | LDAP first; definitive LDAP rejection means NO local fallback | `app/controllers/login.php` |
| Break-glass admin | local argon2id hash, `AuthQuelle` = lokal | `app/sql/cinehausdb.sql` |

## 2. Authorization (RBAC)

- Three-tier hierarchy: `kunde` < `mitarbeiter` < `mgmt` via `hat_rolle()`.
- RBAC: global admin (`mgmt`) + 8 roles, 31+ permission keys via `MitarbeiterRolle` joined with `RolleRecht`.
- Central route guard: `route_guard()` in `app/index.php` before any output; unknown `admin_*` routes fail closed (403).
- Page map: `seiten_recht_map()` in `app/includes/auth.php` is the single source of truth.
- Rev. 53 pages: `admin_pricing_rules` (`pricing.manage`), `admin_loyalty` (`loyalty.manage`), `admin_webhooks` (`webhooks.manage`).

## 3. Input and output

| Risk | Control |
|---|---|
| SQL injection | PDO prepared statements only (`?` placeholders); no variable interpolation in queries |
| XSS | `e()` HTML escaping on every dynamic output, attributes included |
| CSRF | 32-byte session token, `csrf_token()` field + `csrf_verify()` on every POST |
| Open redirect | `?redirect=` whitelisted against `Seite` enum values only |
| File paths | whitelist + `basename()`, never concatenate user input |
| Uploads | extension whitelist |

## 4. REST API security

- Token only via `X-API-Token` header; `?token=` query parameter is rejected immediately (HTTP 401 `query_token_deprecated`, Rev. 53 P1-4) and does not count toward lockout.
- Timing-safe comparison with `hash_equals()`.
- Rate limit: 300 requests per IP per minute (`ApiZugriff`).
- Brute-force lockout: 10 invalid tokens in 15 minutes, 429 + `Retry-After: 900`.
- AI-Concierge (`app/api/ai.php`): own IP rate limit `ai_rate_limit_pro_min` (default 60/min) plus progressive 15-minute lockout after repeated violations.
- Error envelope `{error:{code,message}}` plus legacy `{fehler,code}`.

## 5. Transport and infrastructure

| Layer | Measure | Source |
|---|---|---|
| App headers | `X-Frame-Options: SAMEORIGIN`, `nosniff`, `Referrer-Policy`, `Permissions-Policy` | `app/includes/security.php` |
| Optional headers | HSTS + CSP (default OFF; CSP needs `'unsafe-inline'` due to inline styles) | `app/includes/security.php` |
| DB rights | App user `cinehaus_app` is DML only; schema changes via root import | `app/sql/grants_cinehaus_app.sql` |
| Network | core network internal, DB never published, host ports on 127.0.0.1 | compose files |
| Docker control | web app never touches the Docker socket; read-only proxy | `dev_and_test/tools_dev/docker_proxy.py` |
| Secrets | `.env` only (gitignored); `test_credentials.md` fictional only | `.env.example` |
| Secret storage | AES-256-GCM via `KINO_SECRET_KEY` (`encgcm:`), legacy CBC readable | `app/includes/secrets.php` |

## 6. Findings register (S-1 to S-8)

| # | Finding | Status |
|---|---|---|
| S-1 | `.env` files were tracked in Git | Fixed Rev. 41 (untracked + rotated) |
| S-2 | `.gitignore` comments on same line disabled patterns | Fixed Rev. 41 |
| S-3 | SQL dump with password hashes tracked | Remove from Git (manual) |
| S-4 | `app/config.php` tracked (secret-free) | Documented |
| S-5 | `LDAP_TLS=false` in dev compose | Dev only; TLS required in production |
| S-6 | Fallback secrets in dev compose | Use `:?` mandatory syntax |
| S-7 | `secrets.php` base64 fallback without key; legacy CBC | Hardened Rev. P2 (AES-256-GCM; fallback logs warning) |
| S-8 | `?token=` accepted as query parameter | Fixed Rev. 53 (401 `query_token_deprecated`) |

## 7. Checklist for every change touching input or output

- [ ] SQL: prepared statement only (`?` placeholders)
- [ ] Output: `e()` on every DB/request value
- [ ] POST: `csrf_token()` + `csrf_verify()`
- [ ] Access: `requireRolle()` / `requireRecht()` before any output
- [ ] Write action: `audit('aktion','objekt','detail')`
- [ ] No secret printed, logged or committed
