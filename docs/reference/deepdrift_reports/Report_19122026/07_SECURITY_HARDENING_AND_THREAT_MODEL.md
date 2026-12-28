# 07 — SECURITY HARDENING & THREAT MODEL

> **Roles:** *Principal Software & Security Architect* + *DevOps Architect*
> **Date:** 2026-12-19 · **HEAD:** `65809c2` · **Method:** static code/config review + grep; runtime items `UNVERIFIED (host gate)`.
> **Supersedes** `docs/archive/flach/SECURITY_AUDIT.md` (Rev-32 — stale: PHP 8.3, nextcloud:29, A01 "OK", S1 "v2 delivered"; see `01` D-13).

---

## 0. Hardening verification — Rev. 52 (2026-12-20, live probes on `http://localhost:8081`)

| # | Status | Live evidence |
|---|---|---|
| **S-01** | ✅ FIXED | **Before:** `GET /sql/cinehausdb.sql` → **200, 113 473 B**; `sql/00_setup_db_und_benutzer.sql` 200 (3 497 B), `sql/01_seed_konten.sql` 200 (14 464 B), `sql/09_castcrew_migration.sql` 200 (3 131 B). Directory URLs (`/backups/ /receipts/ /knowledge/ /contracts/ /cli/ /includes/ /tools/`) returned 403 **only** because of `Options -Indexes` — **no `.htaccess` existed in any of them** (`includes/personalities.php` → 200/0 B = executed, so a file inside is already reachable when it is not PHP). `config.php`/`db.php` → 200/0 B = executed, no source disclosure. **Fix:** `<DirectoryMatch "/var/www/html/(kino/)?(sql|backups|receipts|cache|knowledge|contracts|cli|includes|_data_store)">` + `<FilesMatch "\.(sql|ldif|bak)$">` in `docker/apache-vhost.conf`, `dev_and_test/docker_containers/apache/cinehaus-dev.conf`, `docker/local-apache/cinehaus.local.conf`. **After** `apachectl -t` → `Syntax OK`, `apachectl graceful`: `sql/cinehausdb.sql` **403**, `sql/01_seed_konten.sql` **403**, `backups/` 403, `receipts/` 403, `includes/mail.php` 403, `index.php` **200** |
| **S-02** | ✅ FIXED | `includes/auth_ldap.php` JIT links only on `LdapUid = ?` or `(AuthQuelle='ldap' AND Email = ?)`; a local customer row with a `$` hash is never adopted and never promoted; an INSERT that collides with `UQ_Benutzer_Email` fails closed (1062 → `catch` → login refused). Static guard in `test_booking_contract_static.py` (`$b` shadowing) and the auth_ldap query are grep-verified |
| **S-03** | ✅ FIXED | **Before:** `?endpunkt=health&token=<valid>` → **200** and header token → 200. **After:** query token → **401**, header `X-API-Token` → **200** (`api/index.php` + `api/ai.php`); a rejected query attempt is `error_log`ged |
| **S-05** | ✅ FIXED | `image/svg+xml` removed from `admin_films.php` (poster) and `admin_gallery.php` (gallery) whitelists + rejection messages; server-generated placeholder SVGs are unaffected (write path only) |
| **S-06** | ✅ FIXED | prod `docker-compose.yml`: `127.0.0.1:8025/8465/8587/8993/8091` (dev was already loopback; `docker ps` shows `127.0.0.1:*` for the dev stack) |
| **S-07** | ◐ PARTIAL | `*.bak` no longer tracked (resolved). Still tracked: `Films`, root `stalwart_service.py`, `dev_and_test/docker_containers/ldap/acl/olcAccess-backup-20261217-230049.ldif`, `config/.gitkeep` → P2 |
| **S-04, S-08, S-09, S-10** | ⏳ OPEN | Dev container env has `KINO_WEBHOOK_SECRET` **and** `KINO_SECRET_KEY` set → the unsigned-webhook / `plain:` fallbacks are dormant there, but the code paths remain (P2) |
| **NEW** | ℹ️ | `kino/api/openapi.yaml` still documents the `?token=` query parameter → must be removed in the P2 doc sync; the `S-01` fix must be re-verified on the **prod image** (`127.0.0.1:8090`), which was not started here (host gate) |

> S-01 verification command that must stay green (prod image): `for p in sql/cinehausdb.sql sql/01_seed_konten.sql receipts/ backups/; do curl -s -o /dev/null -w "$p %{http_code}\n" "http://127.0.0.1:8090/$p"; done` → 403 for all four.

## 1. Scope & method
- Attack surface reviewed: public front controller (`kino/index.php` + controllers/views), REST API v1 (`kino/api/index.php`), AI endpoint (`kino/api/ai.php`), chat JSON endpoints (`controllers/chat_endpoint.php`), standalone `kino/receipt_preview.php`, upload paths (`admin_films`, `admin_gallery`), auth chain (`includes/auth.php`, `auth_ldap.php`, `controllers/login.php`), outbound integrations (`payments`, `mail`, `webhooks`, `rss`, `llm_bridge`, `ai`, `docker_client`), Docker stacks (prod/dev), Apache vhosts, `.gitignore`/tracked files.
- Grep-verified positives: zero raw superglobal echoes; every POST controller calls `csrf_verify()`; every `admin_*.php` controller has a role/right guard; PDO prepared statements everywhere (only whitelisted identifiers interpolated).

---

## 2. Security findings register

| # | Sev | Finding | Evidence | Fix |
|---|:--:|---|---|---|
| **S-01** | 🔴 CRITICAL | **Prod image serves sensitive directories.** `docker/apache-vhost.conf:8` sets `AllowOverride None` while the whole `kino/` tree is `Require all granted`; only `config.php` is denied (`:15-17`). `Dockerfile:25` copies all of `kino/` (incl. `sql/`, `backups/`, `receipts/`). `cli/backup.php:40-43` writes a `.htaccess` into `backups/` — ignored under `AllowOverride None`. Result on `127.0.0.1:8090`: `/sql/cinehausdb.sql` (schema + seeded hashes), `/backups/cinehaus_*.sql` (full dumps, emails, hashes), `/receipts/Rechnung_*.pdf` (customer PII) downloadable without auth. Dev vhost denies only `receipts\|_data_store` (`cinehaus-dev.conf:19-21`); `backups/` and `sql/` remain exposed there. | paths | Add to **all three** vhosts (prod prefix `/var/www/html/kino/`, dev `/var/www/html/`, LAMP absolute path):`<DirectoryMatch "^/var/www/html/kino/(sql\|backups\|receipts\|knowledge\|contracts\|cli\|includes\|_data_store)">` + `Require all denied` |
| **S-02** | 🔴 CRITICAL | **LDAP JIT privilege escalation.** `includes/auth_ldap.php:111-118` finds a DB row by `LdapUid = ? OR Email = ? OR Name = ?` where `Name = uid without dots` (`:110`). If a customer pre-registered that Name/email, the first real LDAP login adopts that row, sets `Rolle = mgmt/mitarbeiter` (`:130-133`) **and keeps the customer's local hash** (`:124-126`, break-glass) with `AuthQuelle='lokal'` → the attacker logs in locally with their own password and holds staff rights. `controllers/login.php:62` (`WHERE Email = ? OR Name = ? LIMIT 1`, no `ORDER BY`) makes the match nondeterministic. | paths | Only link on `LdapUid = ?` OR (`AuthQuelle='ldap' AND Email = ?`); never adopt a row where `Rolle='kunde'` or `PassHash` starts with `$`; otherwise `INSERT` a fresh LDAP account. Make the local login lookup deterministic: `ORDER BY (Email = ?) DESC, ID_Benutzer LIMIT 1`. |
| **S-03** | 🟠 HIGH | **API token accepted via `?token=` query parameter** → leaks into Apache access logs, proxies, browser history. | `kino/api/index.php:143`; `kino/api/ai.php:38` | Header-only (`X-API-Token`); if the fallback is kept for one release, log a deprecation warning + removal date; update `kino/api/openapi.yaml` securitySchemes + smoke tests |
| **S-04** | 🟠 HIGH | **Throttle bypass / DoS:** login lockout keyed only by email (`includes/auth.php:380-388`) → attacker can lock out any victim's email; `chat_send` limit keyed only by session/account (`controllers/chat_endpoint.php:163-171`) → bypass by dropping the session cookie (LLM cost DoS); `api/ai.php` has an IP rate limit but **no token brute-force lockout** (unlike `api/index.php:133-158`) | paths | Add an IP sliding window beside the email key (mirror `api_locked()`); for chat reuse the `ApiZugriff` table with `Endpunkt='chat_send'` + per-IP count (no schema change); add the lockout block to `api/ai.php` |
| **S-05** | 🟠 HIGH | **SVG upload = stored XSS:** posters and gallery accept `image/svg+xml` | `controllers/admin_films.php:83`, `controllers/admin_gallery.php:26` | Remove `image/svg+xml` from the upload whitelists (generated placeholders remain server-side); if SVG is required, sanitize + force `Content-Disposition: attachment` or a separate media origin |
| **S-06** | 🟠 HIGH | **Prod Stalwart ports on all interfaces** (`8025/8465/8587/8993/8091`) — contradicts the loopback policy of `web` (`127.0.0.1:8090:80`) | `docker-compose.yml:101-105` vs `:22` | Prefix `127.0.0.1:` on all five (dev compose already does, `:383-387`) unless an external-SMTP ADR explicitly wants exposure |

| **S-07** | 🟠 HIGH | **Secret-adjacent artifacts & ignore gaps:** tracked LDAP ACL backup (`dev_and_test/docker_containers/ldap/acl/olcAccess-backup-20261217-230049.ldif`); `data/` (prod Stalwart bind-mount), `config/*.json` (plaintext SMTP password written by root `stalwart_service.py:53,75`), `kino/cache/` are not gitignored; `.gitignore:15` ignores the tracked-and-required `kino/config.php`; local `.env` contains real local DB/admin passwords (gitignored ✔) | `git ls-files`, `.gitignore` | Extend `.gitignore` (`*.bak`, `kino/cache/`, `data/`, `config/*.json`, `dev_and_test/docker_containers/ldap/acl/*backup*`), drop the `kino/config.php` line; **[OWNER]** `git rm --cached` tracked backup + junk, purge history if public; `chmod 600` `.env` and `config/*.json` |
| S-08 | 🟡 MED | Webhooks silently **unsigned** when `KINO_WEBHOOK_SECRET` is empty (`includes/webhooks.php:19-34`) | code | Admin warning when the secret env is empty; refuse to report success as "signed" when the signature header was omitted |
| S-09 | 🟡 MED | `secrets.php` uses AES-256-CBC **without authentication** + base64 "plain:" fallback when `KINO_SECRET_KEY` is missing | `includes/secrets.php:34-52` | Prefer AES-256-GCM with tag; emit a startup warning in plain mode; document `KINO_SECRET_KEY` as mandatory in production |
| S-10 | 🟢 LOW | Admin-configured outbound URLs (LLM endpoint, webhook targets, RSS sources) accept any scheme/host (SSRF surface is admin-only) | `rss.php:52,78`, `webhooks.php:45`, `ai.php` | Scheme allowlist `http/https`, log outbound targets; acceptable as admin-only with a note |
| ✅ | — | Secrets handling baseline: `kino/config.php` has no fallback secrets; `.env`/`.env.bak`/`.docker_proxy_token` ignored; Docker proxy read-only + token + constant-time compare; CSRF everywhere; argon2id hashes (`auth.php:101-105`) | verified | keep |

---

## 3. Secrets inventory & policy

| Secret | Where it lives | Policy |
|---|---|---|
| DB password (`KINO_DB_PASS`), root pass | `.env` (local, gitignored) / compose env | rotate before go-live; never in repo; `kino/config.php` reads via `getenv()` |
| API token (`KINO_API_TOKEN`) | `.env` / env var only; value never in DB (`Konfiguration.api_token_env` stores the **name**) | rotate; header-only transport (S-03) |
| Webhook HMAC (`KINO_WEBHOOK_SECRET`) | `.env` | mandatory in prod (S-08) |
| AI API key | encrypted in `Konfiguration.ki_api_key` (AES via `KINO_SECRET_KEY`) or env name `ki_api_key_env` | `KINO_SECRET_KEY` mandatory in prod (S-09) |
| PayPal / Stripe live keys | env only (`PAYPAL_CLIENT_ID/SECRET`, `STRIPE_SECRET_KEY`) | never in DB/repo (`payments.php:13-15`) |
| SMTP password | env var **name** in `Konfiguration.mail_smtp_pass_env` | value in env; **exception:** root `stalwart_service.py` writes it into `config/stalwart_mail_config.json` plaintext → move + `chmod 600` + gitignore (S-07) |
| Docker proxy token | `dev_and_test/tools_dev/.docker_proxy_token` (ignored, chmod 600) | keep |
| Local demo passwords | `.env` (`CINEHAUS_ADMIN_PASS`, …) + committed demo values in `docs`/`test_credentials.md` (fictional, untracked) | never reuse in prod; rotate per `GUIDE_Production.md` |
| LDAP admin/service passwords | `dev_and_test/docker_containers/.env`, rendered LDIFs (`ldap/generated/` ignored) | dev-only |

---

## 4. Threat model (compact)

| Asset | Actor | Trust boundary | Principal risks |
|---|---|---|---|
| Customer accounts, booking PII, invoices | Anonymous guest / customer | Internet → Apache → PHP | S-01 (direct file exposure), S-02 (privilege escalation), S-05 (SVG XSS), B-09/B-16 (data scoping) |
| Staff/admin sessions, RBAC rights | Employee / admin | Session cookie → `route_guard()` | S-04 (lockout DoS), B-14 (iframe header conflict), CSRF (mitigated) |
| Payment state, membership subscriptions | Customer / external provider | PHP → simulator/live gateway | B-08 (state mis-mapping), B-17 (non-transactional join), S-08 (unsigned webhooks) |
| DB dumps, schema, LDAP ACLs | Host operator / attacker on host | Filesystem → git / web root | S-01, S-07, tracked `.bak` / ACL backup |
| `.env` secrets, integration credentials | Host operator | File system / container env | S-07 (ignore gaps), local shared host |
| LLM runtime / RAG knowledge base | Visitor (chat), admin (config) | PHP → host LLM / `/tmp` cache | Q-9 (worker exhaustion), cache files in shared `/tmp` (`rag.php:207`, `llm_bridge.php:146`), S-10 |
| Dev stack (LDAP/Nextcloud/Collabora/Stalwart) | Local developer | Docker networks | DV-6 (Collabora `SYS_ADMIN` + `seccomp:unconfined`), S-06, dev `.env` |

**Not in scope / accepted:** admin-only SSRF surface (S-10); dev-only LDAP over plaintext (`LDAP_TLS: "false"`, dev compose `:181`); multi-tenant isolation (no tenancy today).

---

## 5. OWASP Top 10 (2021) — corrected assessment

| # | Risk | Status | Notes |
|---|---|---|---|
| A01 | Broken access control | **WATCH** | RBAC/route_guard good, but S-01 (direct object exposure) and S-02 (JIT escalation) violate it |
| A02 | Cryptographic failures | **WATCH** | argon2id ✔, TLS in prod; S-09 unauthenticated CBC + plain fallback |
| A03 | Injection | ✅ OK | PDO prepared statements; identifiers whitelisted; output escaped via `e()` |
| A04 | Insecure design | **WATCH** | live payments without approval flow (B-08), guest checkout inconsistency (B-15), LDAP JIT linking (S-02) |
| A05 | Security misconfiguration | **WATCH** | HSTS/CSP default off (`security.php:59-68`), prod vhost exposure (S-01), all-interface mail ports (S-06) |
| A06 | Vulnerable components | **WATCH** | pin drift nextcloud 29/30/35 (DV-5); watch MariaDB/Nextcloud advisories |
| A07 | Auth failures | **WATCH** | S-04 email-only lockout, no lockout on `api/ai.php`, login `OR Name` ambiguity (B-16) |
| A08 | Integrity failures | **WATCH** | S-08 unsigned webhooks, payment status mapping (B-08) |
| A09 | Logging/monitoring | ✅ OK | `ApiZugriff`, `KiLog`, `AenderungsLog`, Apache stdout logs; add `/healthz` (F-08) |
| A10 | SSRF | **WATCH** (low) | admin-configured URLs only (S-10); add scheme allowlist |

---

## 6. Production hardening checklist (operator)

- [ ] Apply the S-01 `<DirectoryMatch>` deny block in every vhost; verify with curl (403 for `sql/`, `backups/`, `receipts/`).
- [ ] Rotate **all** passwords/tokens; store only in env/`.env`; `chmod 600 .env`; no test/demo account survives (`playbook` in `GUIDE_Production.md`).
- [ ] `KINO_DEBUG=0`; `KINO_SECURE_COOKIES=1` behind TLS proxy; enable HSTS + CSP switches after a CSP review (inline JS/CSS currently require `'unsafe-inline'`).
- [ ] Keep DB port internal; app user DML-only (`kino/sql/grants_cinehaus_app.sql`); schema changes as root only.
- [ ] Move DB dumps out of the web root (or rely on the vhost deny) and schedule `cli/backup.php` + `cli/prune.php` + `cli/mail_queue.php` + `cli/webhook_cron.php` (cron docs: `GUIDE_Production.md`).
- [ ] Set `KINO_SECRET_KEY` (32-byte random) and `KINO_WEBHOOK_SECRET`; verify no `plain:` rows in `Konfiguration`.
- [ ] Live payments: keep `zahlung_modus=simulation` until F-04 ships the approve/capture flow; document the decision.
- [ ] Stalwart: loopback-only ports (S-06) + persistent volumes (B-19); never expose the Docker socket; no `phpMyAdmin` in prod.
- [ ] Review `docs/guides/03_guides/GUIDE_Production.md` and update it with the S-01/S-06/B-19 steps (P2-6).

---

## 7. Verification commands (host gate)

```bash
# S-01: file exposure must be 403 in the running prod image
for p in sql/cinehausdb.sql receipts/ backups/ knowledge/; do
  curl -s -o /dev/null -w "$p %{http_code}\n" "http://127.0.0.1:8090/$p"; done
# S-02: static guard + LDAP drill
grep -n "LdapUid = ? OR" kino/includes/auth_ldap.php        # must no longer match Name
# S-03: header-only token; query token must be rejected (or warn)
curl -s -o /dev/null -w '%{http_code}\n' -H 'X-API-Token: X' "http://127.0.0.1:8081/api/index.php?endpunkt=health"
# S-05: SVG upload rejected (expect validation error)
# S-06: ports bound to loopback only
docker compose -f docker-compose.yml config | grep -A2 stalwart-mail
# S-07: no tracked backups and ignore rules present
git ls-files | grep -Ei 'backup|\.bak' ; git check-ignore -v data/ config/x.json kino/cache/x
```


