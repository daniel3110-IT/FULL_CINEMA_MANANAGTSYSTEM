# Dev/Test Troubleshooting

> **Audience:** developers running the CINEHAUS Dev/Test environment.
> **Related:** [`quick_start.md`](quick_start.md) · [`seed_dev_test.md`](seed_dev_test.md) ·
> `docs/guides/03_guides/GUIDE.md` §7 (detailed LAMP guide) ·
> `docs/project/topics/09_Testing_QA_and_Operations/03_runbooks_and_monitoring.md`.

---

## 1. Database connection failures

| Symptom | Likely cause | Fix |
|---|---|---|
| `SQLSTATE[HY000] [1045] Access denied` | `.env` missing/wrong `KINO_DB_PASS`, or `cinehaus_app` user not created | fill `.env`, re-create DB user (GUIDE §7a), or grant privileges |
| `Table 'cinemagsys.Film' doesn't exist` | schema not imported (or empty volume) | `sudo mariadb -u root < app/sql/cinehausdb.sql` |
| `Unknown database 'cinemagsys'` | schema never imported | same as above |
| `seed_all.php` exits without message | DB pre-check failed silently | re-run; the pre-check prints the hint for 1045 |

---

## 2. POS "Kassensystem" — blank or empty workspace

The POS is a standalone shell at `?seite=admin_pos` (no public nav/footer).

| Symptom | Root cause | Fix |
|---|---|---|
| Page is blank entirely | not authenticated as `mgmt`/box-office role | log in with a staff account; `requireRolle('mgmt')` guards the route |
| Page renders but left column says “Keine Vorstellungen für diesen Zeitraum.” | no showtimes in the DB for today/tomorrow | add films + showtimes (admin) or run `php dev_and_test/tes_seed/seed_all.php` (adds movies 401–422 + showtimes) |
| “Bitte links eine Vorstellung wählen…” stays | no screening selected | click a showtime in the left column |
| “Keine Snacks & Getränke in der Datenbank.” | snack catalogue not imported | re-import `app/sql/cinehausdb.sql` (static snack seed) |
| Cart/seat map never updates | `pos_workspace.js` not loaded | verify `app/assets/js/pos_workspace.js` exists and the page source references it with `?v=` |
| No open register session | `KassenSession` table missing or empty | the “Kasse öffnen” (Open register) form opens one; if the table is missing the helper degrades to `null` — run the schema import |
| Styles missing | `pos.css` / `pos_workspace.css` not found | check `app/assets/css/` and Apache DocumentRoot is `app/` |

> The POS view degrades gracefully on a clean database: it renders the shell
> and an honest empty state. A fully blank page is almost always an
> **authentication redirect** or a **PHP fatal** — check the PHP error log.

---

## 2b. POS configuration cannot be saved (`app/cache` not writable)

| Symptom | Root cause | Fix |
|---|---|---|
| Admin-Interface → POS-Konfiguration → „POS-Konfiguration speichern“ shows `Fehler: POS-Konfiguration konnte nicht gespeichert werden (Schreibrechte für app/cache prüfen).` | the web user (`www-data` / `nfsnobody` on the host LAMP) cannot write `app/cache/` — the directory is missing or owned by the checkout user | `mkdir -p app/cache && chmod 0777 app/cache` (same mode as `app/receipts/`) · Docker stack: `docker compose up -d --build` (the `Dockerfile` creates + chowns the directory) |

- The file settings live in `app/cache/`: `pos_config.json` (POS configuration),
  `beleg_layout.json` (receipt layout), `rss_news.json` (RSS cache) and `query/`
  (query cache). All are created on demand and gitignored — only the directory
  itself ships (`app/cache/.gitkeep`).
- The Apache vhosts deny web access to `app/cache` (Rev. 52, S-01).
- The precise path is in the PHP error log: `[admin_pos_config] POS configuration
  not writable: …/app/cache/pos_config.json`.

---

## 3. Seeder failures

| Symptom | Fix |
|---|---|
| `seed_all.php` aborts after one seeder | read that seeder's output (chain stops); fix the cause and re-run — it is idempotent |
| duplicate-key errors | use `INSERT IGNORE` paths / fixed ID bands; re-run is safe |
| `seed_all.php: Kein PHP CLI` | run from a shell with the `php` CLI available (or `docker exec cinehaus-web php cli/seed_all.php`) |
| seeded users cannot log in | passwords are argon2id hashes — re-run the seeder to refresh; check `dev_and_test/credentials/` for the fictional passwords |

---

## 4. Gate failures

| Gate | Typical fix |
|---|---|
| `code_audit.py` exit 1 | fix long lines (>120 cols) / secret-pattern hits; never commit secrets |
| `php_lint_fallback.py kino` findings | fix PHP syntax in the named file |
| `smoke.sh` failures | 2 known pre-existing seat-data deviations are expected; anything else is a regression |
| `quality_gate.sh` red | run the individual gates above to isolate |

---

## 5. Docker dev stack

| Symptom | Fix |
|---|---|
| `cinehaus-ldap is unhealthy` | reset stale volumes: `bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes` |
| compose up does nothing for a profile | start with the profile, e.g. `docker compose --profile identity up -d` |
| schema missing in an existing volume | `bash dev_and_test/docker_containers/bin/db-ensure-schema.sh` (re-imports the idempotent schema, no data loss) |
| port conflicts | change published ports in `dev_and_test/docker_containers/.env`; default app port **8081** |
| container start fails silently | check `docker logs <container>`; the Control Center serializes compose actions |

---

## 5b. AI connection test fails — local runtime (LM Studio) not reachable

| Symptom | Cause | Fix |
|---|---|---|
| Admin → KI → „Verbindung testen“: `Nicht erreichbar (HTTP 0) unter http://host.docker.internal:1234/v1/models` · curl: `Could not connect to server` | LM Studio (or Ollama) listens on **127.0.0.1 only** — the Docker web container reaches the host via `host.docker.internal` (host-gateway, typically `172.17.0.1`), not loopback | rebind the server: `lms server stop` then `lms server start --port 1234 --bind 0.0.0.0` (binary: `~/.lmstudio/bin/lms`), or LM Studio GUI → Developer → Server → **Serve on Local Network** |

- Persist the binding: set `LMS_SERVER_HOST=0.0.0.0` in the shell profile (the `lms`
  CLI documents this env var for `--bind`).
- Verify from the host: `curl http://172.17.0.1:1234/v1/models` → model list;
  the app test then answers `Verbunden: N Modell(e) am Endpoint verfügbar.`
- The endpoint field stays `http://localhost:1234/v1` — the app rewrites
  `localhost`/`127.0.0.1` to `host.docker.internal` in the Docker stack.
- **Security (Dev/Test only):** `0.0.0.0` exposes the local runtime to the LAN —
  keep the host firewall closed for port 1234; never use this on production.

---

## 6. Logs and diagnostics

- PHP/Apache: `docker logs cinehaus-web` (dev stack) or the Apache error log.
- Application audit trail: `AenderungsLog` table (via `audit()`).
- Config sanity: `php dev_and_test/tes_seed/config_check.php` (if present) / `php -l <file>`.
- Backup/restore drill: `dev_and_test/tools_dev/backup_cinehaus.sh` +
  `restore_cinehaus.sh` (see `docs/guides/operations/backup_recovery.md`).

---

*Rev. 65 (2026-12-21) — new setup guide.*
