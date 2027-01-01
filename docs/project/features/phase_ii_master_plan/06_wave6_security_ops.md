# Wave 6 — Security Hardening & Operations

> Features: F-152 (S, P2), F-155 (S, P2), F-156 (M, P2)
> Depends on: nothing hard (independent of Waves 1–5; docs touch root files)

## Slice order

```
S6-A  F-152  session hardening review (cookies, rotation, idle timeout)
S6-B  F-155  dev/prod parity checklist in DOCKER_AND_INFRASTRUCTURE.md
S6-C  F-156  backup/restore drills (scripts + verifiable procedure)
```

---

## F-152 — Session hardening review

**Current (verified):** `session_start_secure()` called from `app/index.php`
(line 22) before any session use; `KINO_SECURE_COOKIES` env flag documented
in `.env.example` (1/on, 0/off, empty=auto HTTPS detect).

### Atomic steps

1. Read `app/core/auth/session.php` completely; record current ini settings.
2. Enforce in `session_start_secure()` (smallest diff):
   - `session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
     'secure' => <auto per KINO_SECURE_COOKIES>])` (verify what exists first;
     only patch missing pieces);
   - `ini_set('session.use_strict_mode', '1')`;
   - `ini_set('session.gc_maxlifetime', '1800')` (30 min idle policy) and
     an `$_SESSION['last_activity']` check: if older than 1800 s → clear
     session + restart (keep login redirect behaviour).
3. Session ID rotation on privilege change:
   - in login success path (`app/core/auth/identity.php` or controller —
     grep `session_regenerate_id` first): ensure rotation exists after
     successful login and on role/permission change (`audit` already logs).
   - If missing, add `session_regenerate_id(true)` at login success.
4. Document checklist: `docs/project/features/phase_ii_master_plan/F-152_session_hardening.md`
   (cookie flags, rotation points, timeout values, verification commands).
5. Acceptance: `php -r` CLI check of `session_get_cookie_params()` under
   emulated settings; smoke login flow unaffected; gate green.

---

## F-155 — Dev/prod parity checklist

### Atomic steps

1. Append a new numbered section to `DOCKER_AND_INFRASTRUCTURE.md`
   (`## N. Dev/Production parity checklist` — pick next free number after
   reading tail of file, likely §7+/§8+).
2. Per-service table covering every compose service (verified from the file's
   own §1 matrix): web (monolith :8081/:8090), db (MariaDB 11.4), redis,
   stalwart-mail, ldap, authentik (4), nextcloud (3), erp (3), mqtt,
   pos-simulator, sim-bundles.
   Columns: Service | Dev config | Prod config | Parity gap | Risk.
3. Keep ≤ 120 lines; no secrets; English only.
4. Acceptance: every service named in §1 matrix has one row; file remains
   within doc size conventions.

---

## F-156 — Backup/restore drills

### Atomic steps

1. Create `dev_and_test/tools_dev/backup.sh` (bash, `set -euo pipefail`):
   - `mysqldump --single-transaction cinemagsys | gzip` →
     `dev_and_test/backups/<UTC timestamp>/cinemagsys.sql.gz`
     (env-overridable `KINO_DB_*`, runs inside container via
     `docker exec cinehaus-db` when local mariadb is absent — check
     `dev_and_test/bin/demo.sh` for the existing DB import pattern first);
   - tar volumes: `app/media/` → `media.tar.gz`;
   - write `SHA256SUMS` + `manifest.json` (timestamp, sizes, checksums).
2. Create `dev_and_test/tools_dev/restore.sh`:
   - args: backup dir; verifies `SHA256SUMS` first (exit 1 on mismatch);
   - restores DB (import via `mariadb cinemagsys < dump.sql`, root creds
     from env), restores media files after extracting to temp + rsync/cp.
3. Create `dev_and_test/tools_dev/backup_verify.py` (stdlib):
   - validates checksums, gzip header, SQL dump contains expected CREATE
     TABLE count (> 0) and a `-- Dump completed` trailer; prints PASS/FAIL.
4. Document drill: `docs/guides/operations/backup_restore.md` — procedure,
   commands, verification steps, RPO note; Dev/Test only boundary (§2e).
5. Acceptance: run backup → verify → restore in dev DB; verify script PASS.

---

## Notes / boundaries

- No production credentials, no production access (AGENTS.md §2e).
- All scripts are Dev/Test assets → live under `dev_and_test/` (AGENT.md §6
  exception rule).
- F-138 (350-line burn-down) intentionally NOT planned (constraint #2).
- F-162 … F-165 (multi-tenancy) intentionally NOT planned; F-166 guard
  (Wave 1) actively blocks any such code.
