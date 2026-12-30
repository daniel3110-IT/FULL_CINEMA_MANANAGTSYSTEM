# Security Audit

Scope: CINEHAUS web app (PHP 8.3, MariaDB), REST API v1/v2, local dev stacks
(LAMP + Docker). Checklist orientation: OWASP Top 10 (2021) + ASVS v4.

## 1. Secrets handling (binding rules)

1. **No global OS `.env`.** Secrets must NEVER be placed in `/etc/environment`,
   `~/.profile`, `~/.bashrc` or any global shell config. Allowed sources, in
   precedence order: real environment variables (Docker `env_file`/`SetEnv`),
   project-local `<root>/.env` (gitignored, loaded by `app/config.php`).
2. `.env.example` templates are committed; real `.env` never is.
3. API keys are stored as **env-var names** in the DB config (e.g.
   `ki_api_key_env`), values never in the database (existing policy, Rev. 19/29).
4. `test_credentials.md` contains fictional demo data only.
5. Docker dev secrets live in `dev_and_test/docker_containers/.env` (compose `env_file`, gitignored).

## 2. OWASP Top 10 checklist

| # | Risk | Status | Notes |
|---|------|--------|-------|
| A01 | Broken access control | OK | Role hierarchy `mgmt ⊇ mitarbeiter ⊇ kunde`; staff login username-only; admin pages mgmt-gated; DML-only DB user `cinehaus_app` |
| A02 | Cryptographic failures | OK | `password_hash()` for accounts; HMAC-SHA256 webhook signatures; TLS mandatory in production |
| A03 | Injection | OK | PDO prepared statements everywhere (Rev. 14); output escaping via `htmlspecialchars()`; **fix A4 below** |
| A04 | Insecure design | OK | Separation web/API/simulations; receipts + `_data_store` denied by vhost |
| A05 | Security misconfiguration | Watch | HSTS/CSP switches default OFF (documented, Rev. 29); enable for production |
| A06 | Vulnerable components | Watch | No composer runtime deps (own loader); pin Docker image tags; watch MariaDB/Nextcloud advisories |
| A07 | Auth failures | OK | Login throttling, session hardening, audit log (`includes/security.php`) |
| A08 | Integrity failures | OK | Signed webhooks; simulations are ephemeral and isolated |
| A09 | Logging/monitoring | OK | `ApiZugriff` rate limiting (300/min/IP), `KiLog`, Apache logs; LlmBridge logs errors server-side only |
| A10 | SSRF | Watch | LLM base URLs come from env only (never user input); outbound allowlist recommended |

## 3. Findings & required fixes

| ID | Severity | Finding | Fix | Status |
|----|----------|---------|-----|--------|
| S1 | High | API v1 accepts `?token=` (tokens land in access logs/proxies) | Header-only in v2 (`X-API-Token`); strip `token` from v1 logs | v2 delivered |
| S2 | Medium | Dev stacks could be exposed to LAN via 0.0.0.0 publish | Compose publishes on `8081/8082/8080` localhost-only by default on Ubuntu; firewall check documented | Done |
| S3 | Medium | Nextcloud (and other optional integrations) increase dev attack surface | Profiles (`tools`, `nextcloud`) keep them OFF unless started explicitly | Done (Rev. 49: Mailcow entfernt) |
| S4 | Low | phpMyAdmin default credentials risk | Credentials via `dev_and_test/docker_containers/.env`; never commit | Done |
| S5 | Low | `host.docker.internal` exposes host ports to containers | Only LLM ports 1234/11434 needed; LM Studio "serve on local network" must stay OFF | Documented |

## 4. Container security (dev stack)

- Images pinned by major tag (`mariadb:11.4`, `phpmyadmin:5`, `nextcloud:35-apache`).
- No `privileged` containers; no Docker socket mounted into app containers.
- DB app user has DML-only rights; DDL as root only (`app/sql/grants_cinehaus_app.sql`).
- The Docker-management admin module (Phase 4) must talk to a **local socket
  proxy**, never expose the Docker socket to the web container.

## 5. Production hardening reminder

Rotate all demo passwords; enable HSTS + CSP switches; set `KINO_DEBUG=0`;
move behind TLS reverse proxy; run database backups (`dev_and_test/tes_seed/backup.php`);
see `docs/guides/` production guide.