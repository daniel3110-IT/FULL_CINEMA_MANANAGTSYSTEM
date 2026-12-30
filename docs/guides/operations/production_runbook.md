# Production Deployment Runbook — AI-Free Handover

> **Audience:** human DevOps engineers / system administrators.
> **Hard rule (AGENTS.md §2e):** Production is **AI-free**. No AI session,
> credential, or agent reaches the production environment. Every step below
> is deterministic and executed by a human operator.
> **Related:** [`initial_configuration.md`](initial_configuration.md) ·
> [`safe_updates.md`](safe_updates.md) · [`backup_recovery.md`](backup_recovery.md) ·
> template repo: `00_AI_PROJECT_TEMPLATES/blueprints/infrastructure/prod-handover-protocol.md`
> (canonical handover protocol template; external to this repo).

---

## 0. Release handover package (from Dev/Test)

The only Dev/Test → Production path is a **frozen handover package**:

| Item | Requirement |
|---|---|
| Source | reviewed commit / tagged release of `FULL_CINEMA_MANANAGTSYSTEM` |
| Checksums | `checksums.sha256` (SHA-256) for every artefact — verified by the operator |
| Migrations | idempotent SQL (`app/sql/cinehausdb.sql`) — safe to re-run |
| Rollback | plan + previous backup reference (see [`safe_updates.md`](safe_updates.md) §6) |
| Runbook | this document + the release checklist signed by the human operator |
| Sign-off | `RELEASE_CHECKLIST.md` completed **before** touching production |

```bash
# operator: verify the handover package checksums (fail-closed)
sha256sum -c checksums.sha256 || { echo "CHECKSUM MISMATCH — STOP"; exit 1; }
```

---

## 1. Server baseline

| Component | Requirement |
|---|---|
| OS | current LTS Linux (Debian/Ubuntu family), hardened |
| Web server | Apache 2.4 + PHP 8.5 (`mod_php`), extensions `pdo_mysql`, `ldap`, `intl` |
| Database | MariaDB 11.4, local socket or private network only |
| TLS | HTTPS terminated at the reverse proxy; HSTS switch enabled after verification |
| Filesystem | `app/` as DocumentRoot; `app/receipts/` and `_data_store/` writable, gitignored |
| Backups | off-host target reachable and tested |

Ports: public **80/443** (reverse proxy) → app; **prod web 8090** is the
compose-published port in the reference stack. Database, simulators and dev
ports stay closed to the internet.

---

## 2. Secrets and environment

1. Create the production `.env` (never copied from Dev/Test — fresh values):
   - `KINO_DB_PASS` — production DB password (generated)
   - `KINO_API_TOKEN` — REST API token (generated)
   - `KINO_SECRET_KEY` — HMAC key for signed payloads (generated; rotating it
     invalidates QR tickets)
   - optional: SMTP (`mail_smtp_*`), payment provider keys (env-var names
     only in `Konfiguration`; values stay in `.env`)
2. File permissions: `chmod 600 .env`, owner = deploy user.
3. Confirm no secret is committed: `.gitignore` excludes `.env`; only
   `.env.example` (placeholders) is in the repo.
4. **Rotate every Dev/Test password** before go-live (seeded demo passwords
   are public by design).

---

## 3. Database setup (clean, zero test data)

```bash
# 1) ONE COMMAND (Rev. 70): schema without demo seeds + initial website admin.
#    Requires a DDL-capable DB account (KINO_DB_ROOT_USER / KINO_DB_ROOT_PASS,
#    default root). The DML-only app user cannot run DDL by design.
KINO_ADMIN_LOGIN=admin@<cinema-domain> \
KINO_ADMIN_PASSWORD='<generated-strong-password>' \
php dev_and_test/tes_seed/install_clean.php

# 2) create / verify the DML-only application user
sudo mariadb -u root -e "
  CREATE USER IF NOT EXISTS 'cinehaus_app'@'localhost' IDENTIFIED BY '<KINO_DB_PASS>';
  GRANT SELECT, INSERT, UPDATE, DELETE ON cinemagsys.* TO 'cinehaus_app'@'localhost';
  FLUSH PRIVILEGES;"
```

- `install_clean.php` applies the full DDL from `app/sql/cinehausdb.sql`
  (idempotent) but **skips every demo/test seed row** (films, halls, screenings,
  snacks, news, guestbook, pricing rules, …) and keeps only system lookup data
  (`Konfiguration`, RBAC roles/permissions, seat classes, loyalty tiers/rewards).
- Manual alternative as root: `sudo mariadb -u root < app/sql/cinehausdb.sql`
  — WARNING: that raw import also loads the static demo catalogue shipped
  inside the file; Dev/Test only.
- Do **not** run `php dev_and_test/tes_seed/seed_all.php` in production — it imports demo
  users, bookings and catalogues (Mode B, Dev/Test only).
- Verify the import printed sane diagnostic counters (halls, seats, schema).

---

## 3b. Media files (clean, zero demo media; Rev. 66)

Runtime media dirs ship **empty** (`.gitkeep` only); no demo poster, backdrop,
badge or seat plan is part of a production deployment:

| Dir | Expected state | Filled by |
|---|---|---|
| `app/media/movies/poster/` | `coming_soon_placeholder.svg`, `special_placeholder.svg`, `.gitkeep` | operator poster uploads (admin → Filme) |
| `app/media/movies/placeholderposter/` | `.gitkeep` | generated demo only — must stay empty in production |
| `app/media/movies/backdrops/` | `.gitkeep` | demo only — must stay empty |
| `app/media/gallery/` | `.gitkeep` | operator gallery uploads |
| `app/media/ads/` | `.gitkeep` | operator ads uploads |
| `app/assets/img/cinema_assets/badges/` | `.gitkeep` | generated demo only |
| `app/assets/img/cinema_assets/halls/` | `.gitkeep` | `php app/tools/generate_halls.php` (operator halls) |

- **Docker image:** the Dockerfile purges any seeded media after `COPY app/`
  (Rev. 66 block) — nothing to do.
- **LAMP copy:** after copying `app/`, remove every file under
  `app/media/movies/placeholderposter/`, `app/media/movies/backdrops/`, `app/media/gallery/`,
  `app/media/ads/`, `app/assets/img/cinema_assets/{badges,halls}/` and every
  `*_original.*` / film `*_placeholder.svg` in `app/media/movies/poster/`
  (keep `coming_soon_placeholder.svg` + `special_placeholder.svg`).
- Verify: `find app/media app/assets/img/cinema_assets/{badges,halls} -type l`
  prints nothing (no Dev/Test symlinks in the deployed tree).
- **Never** ship `dev_and_test/` (seed store `dev_and_test/assets/dev_test_media/`
  included) — see [`../setup/media_assets.md`](../setup/media_assets.md).

---

## 4. Initial accounts (production)

1. The website admin account (`mgmt`) is created by `install_clean.php` (§3).
   To reset its password later (e.g. after a lockout):

```bash
php dev_and_test/tes_seed/reset_password.php <login> '<new-strong-password>' --mgmt
```

2. First login at `https://<domain>/index.php?seite=login`.
3. Immediately change the password; enable the security switches
   (`admin_system`: security headers ON, HSTS once HTTPS verified).
4. Create staff accounts (`admin_employees`) — **admins create employees only**.

| Account | Role | Purpose |
|---|---|---|
| Website admin | `mgmt` | full management interface |
| Staff accounts | `mitarbeiter` + RBAC role | box office, projection, etc. |
| DB account | `cinehaus_app` (DML-only) | application runtime |

---

## 5. Go-live smoke verification (operator checklist)

- [ ] `https://<domain>/index.php?seite=home` — HTTP 200, layout renders
- [ ] `?seite=login` — admin can log in; wrong password is rejected
- [ ] `?seite=admin_panel` — admin panel responsive
- [ ] `?seite=admin_pos` — POS workspace renders; empty-state message OK
      (no films configured yet)
- [ ] `?seite=management` — management interface opens
- [ ] `?seite=admin_system` — security headers active
- [ ] `.env` not web-accessible (`https://<domain>/.env` → 403/404)
- [ ] `app/receipts/` and `_data_store/` are not browsable
- [ ] Media baseline clean — no demo media, no symlinks (see §3b)
- [ ] Backup job executed once and verified (see [`backup_recovery.md`](backup_recovery.md))
- [ ] `RELEASE_CHECKLIST.md` signed by the operator

> **Do not** run an exploratory production query, and never hand over an
> unverified script. If a smoke check fails: stop, restore the previous
> backup reference, and escalate per the handover protocol.

---

## 6. Next steps

1. **Configure the cinema** → [`initial_configuration.md`](initial_configuration.md).
2. **Publish future releases** → [`safe_updates.md`](safe_updates.md).
3. **Set up backups** → [`backup_recovery.md`](backup_recovery.md).

---

*Rev. 65 (2026-12-21) — new production runbook (AI-free).*
