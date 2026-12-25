# 01_FIX_DOCKER_CONTAINERS_STACK_EXECUTION.md — Dev stack SQL error remediation (Rev. 42)

> **Status:** execution plan · **Priority: P0** (blocks ALL dev/stack operations) · **Date:** 14.12.2026
> **Executor:** Qwen4 35B A3B / DeepSeek V4.1 Flash 1017 / Qwen 3.6 Plus
> **Root cause:** `FIx_Docker-dev-setck.md` — "SQL Fehler beim Laden der Webseiten" = empty DB tables or wrong credentials on volumes created before Rev. 40.

## 1. Problem diagnosis (file-evidence based)

| Symptom | Root cause | File evidence |
|---|---|---|
| `1146 Table 'cinemagsys.Film' doesn't exist` | DB volume created BEFORE Rev. 40 `05_cinehausdb.sh` fix → `initdb/` scripts were skipped → empty `cinemagsys` | `docker/dev/initdb/05_cinehausdb.sh` header (runs ONLY on empty volume) |
| `1045 Access denied for 'cinehaus_app'` | `.env` regenerated 13.12 with new `KINO_DB_PASS`; existing DB still has old password | `docker/dev/.env` timestamps + `20_nextcloud_db.sh` env-interpolation pattern |
| `cinehaus-ldap exited (1)` | Half-initialized LDAP volumes (osixia bootstraps only when BOTH volumes empty) | log line 3847; `bin/ldap-reset.sh` exists but unused |

## 2. Execution steps (atomic, sequential — do NOT skip)

### Step 1: Run `db-ensure-schema.sh` (existing script)

**Command:**
```bash
cd KI_CINEHAUS
bash docker/dev/bin/db-ensure-schema.sh
```

**Expected output:** `[db-ensure] Schema vorhanden (cinemagsys.Film existiert)` OR `[db-ensure] Import abgeschlossen.`

**Rollback:** None needed — script is idempotent.

### Step 2: Create `bin/db-sync-credentials.sh` (NEW FILE)

**Target path:** `docker/dev/bin/db-sync-credentials.sh`
**Purpose:** Reconcile existing volumes with current `.env` passwords.

**Script logic:**
1. Read `MARIADB_ROOT_PASS`, `KINO_DB_PASS`, `NEXTCLOUD_DB_PASS` from `docker/dev/.env`
2. `ALTER USER 'cinehaus_app'@'%' IDENTIFIED BY ...` (or CREATE IF NOT EXISTS)
3. `ALTER USER 'nextcloud_app'@'%' IDENTIFIED BY ...`
4. `FLUSH PRIVILEGES`

**Make executable:** `chmod +x docker/dev/bin/db-sync-credentials.sh`

### Step 3: Wire into `stack_executor.py`

**Target:** `tools/stack_executor.py` — `start_stack()` function

After the LDAP render call and BEFORE `docker compose up`, insert:
```python
sync_script = COMPOSE_DIR / "bin" / "db-sync-credentials.sh"
if sync_script.is_file():
    rc, out = run(["bash", str(sync_script)], timeout=30, cwd=COMPOSE_DIR)
    if rc != 0:
        log(f"[executor] credential sync warning: {out}")
```

### Step 4: LDAP recovery procedure

When `cinehaus-ldap` exits with code 1:
```bash
bash docker/dev/bin/ldap-reset.sh --yes
cd docker/dev && docker compose --profile identity up -d ldap lam
```

### Step 5: Fix `docker/dev/.env` comment + generate KINO_SECRET_KEY

- Update comment: remove "NEXTCLOUD_DB_PASS must stay changeme-nextcloud" (obsolete since Rev. 38)
- If `KINO_SECRET_KEY=` empty: run `openssl rand -hex 32` → paste into `.env`

### Step 6: Fix Control Center probe bug (F-INF-04)

**Target:** `tools/cinehaus_control_gui.py`
**Problem:** URL exploded character-by-character (`h t t p : ...`) → `command not found: h` → `rc=127`.
**Fix:** Replace the faulty probe section with a proper `urllib.request.urlopen('http://127.0.0.1:1234/v1/models', timeout=5)`. Remove `cd probe`.

## 3. Verification checklist

- [ ] `docker exec cinehaus-db mariadb ... -e "SHOW TABLES;"` → 33 tables
- [ ] `docker exec cinehaus-web php cli/seed_all.php` → no SQL errors
- [ ] `curl -s http://localhost:8081/?seite=home` → CINEHAUS, status 200
- [ ] `docker compose ps` → web=running, db=healthy, ldap=healthy
- [ ] `bash tests/smoke.sh http://localhost:8081` → ≥47/49
- [ ] Control Center "Start All" → rc=0 (not 127)

## 4. Rollback

- Schema import fails: `docker compose down -v` + re-up (destroys all DB data)
- Credential sync breaks: revert `.env` KINO_DB_PASS, re-run sync
- LDAP reset loses users: re-run `bin/ldap-render.sh` + `compose up -d`

## 5. References

- `FIx_Docker-dev-setck.md` — original problem statement
- `logs/web_20261214_193339.log` — failure chain log
- `00_MASTER_SYSTEM_ARCHITECTURE.md` — findings F-INF-01 through F-INF-07
