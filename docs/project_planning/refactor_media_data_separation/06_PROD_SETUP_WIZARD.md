# Part E (2/2) — Production Setup Wizard & Production-Readiness Audit

> Wave: `refactor_media_data_separation` · Pending slice P4 (UI wiring) + audit notes

## 1. Empty-state production boot (APP_ENV=prod)

Starting point: `database/master_db.sql` applied (DDL + system lookups only, zero
demo rows) and the initial admin created by `dev_and_test/tes_seed/install_clean.php`
(`KINO_ADMIN_LOGIN` / `KINO_ADMIN_PASSWORD`, argon2id, min 10 chars — already
production-safe, Mode A).

Wizard steps to guard and persist (configurations keys `wizard_*`):

| Step | Scope | Persists |
|---|---|---|
| 1 | Local administrator account | `members` role `mgmt` (install_clean already covers) |
| 2 | LDAP: external server (host/port/base/bind) OR internal OpenLDAP init | `configurations`: `ldap_host`, `ldap_port`, `ldap_base_dn`, `ldap_mode` (`external`/`internal`/`off`) |
| 3 | Cinema branding: name + logo upload → `app/media/images/logos/` | `configurations`: `cinema_name`, `cinema_logo_path` |
| 4 | Infrastructure: halls 1..N, seat layouts, POS registers, hardware devices, barcode/QR scanners, staff assignments | `halls`, `seats`, `PosRegistry`, `DeviceRegistry`, `admin_employees` |
| 5 | Granular RBAC/permissions | `roles`, `role_permissions`, department union rows |
| 6 | Select initial active modules | `modules.is_active` rows |

State machine: `wizard_step_completed` (int 0..6) in `configurations`; each step is
idempotent; the wizard page redirects to the first incomplete step until 6/6.

## 2. What exists vs what P4 adds

Can existing:
- `dev_and_test/tes_seed/install_clean.php` (Mode A clean install; schema + one admin).
- `admin_setup` route + view (Rev. 83 S21 operator setup & demo-data wizard) — the
  seed-side wizard. P4 extends it (or adds `admin_setup_wizard`) for the prod
  empty-state chain above.
- `app/includes/integrations.php` flag contract (`integration_guard()`), LDAP client,
  pos/display registries (`admin_pos_registry`, `admin_display_registry`).

P4 registration edits (same 4-file pattern as P5):
`app/index.php` enum+title+shell entry, `seiten_recht_map()`, page/controller/view
triple, e2e test.

## 3. Production-readiness audit (status 2026-12-29)

| Requirement | State | Evidence |
|---|---|---|
| `.env` secrets only | OK | `app/config.php` .env loader, no fallback passwords (Rev. 19) |
| SSL/TLS readiness | OK | `KINO_SECURE_COOKIES` auto/1/0 + `FORCE_HTTPS` compose env |
| Session hardening | OK | `session_start_secure()` httponly/SameSite/timeout (Rev. 46) |
| Login throttling | OK | `login_attempts` table + rate limit |
| Healthchecks | OK | compose healthchecks web/db; `app/healthz.php` exists |
| Log rotation | OK | json-file 10m × 3 on all compose services |
| Backup hooks | PARTIAL | `KINO_BACKUP_DIR` env documented (must stay outside webroot); backup CLI exists in `dev_and_test/tes_seed/` |
| Error handling envelope | OK | API v1 `{error:{code,message}}` + problem+json |
| Audit trail | OK | `audit_log` + `audit()` on state changes (`AGENT.md` §6.3) |
| Secrets at rest | OK | `KINO_SECRET_KEY` AES-256 for admin-panel API keys |
| Clean prod DB baseline | NEW | `database/master_db.sql` (this wave) — zero demo rows |
| Module toggling | NEW | registry + `modules` table (this wave); UI wiring pending P5 |
| Zero hardcoded paths | NEW | docs cleaned (S8); `CINEMA_DEMO_DATA_ROOT` env contract (S9) |

## 4. Outstanding production notes

1. `docker-compose.yml` (prod) mounts `./app/sql/cinehausdb.sql` as initdb — after P1
   the cutover to `database/master_db.sql` MUST ship together with `install_clean.php
   --from-master` (or the prod init moves to an explicit migration step).
2. The Dockerfile purge block (Rev. 66) lists old media dirs — update together with P1.
3. Backup directory must remain outside the web root (documented, enforced in
   `docs/guides/operations/backup_recovery.md`).
4. Production remains AI-free (`AGENTS.md` §2e) — no change introduced by this wave.

## 5. Acceptance

- [x] Audit table above written with measured evidence.
- [x] Clean DB baseline + module registry deliverables exist.
- [ ] P4: wizard UI + guards + e2e (registered follow-up).
