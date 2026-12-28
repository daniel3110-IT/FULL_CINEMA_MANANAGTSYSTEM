# Phase 01 — System & Dependency Audit (Workstream 1)

> Status: **DONE** (16.12.2026) · Depends on: Phase 00 · Gate result: `code_audit.py` exit 0

## 1. Objective

Audit every guide in `docs/guides/03_guides/` against the actual codebase requirements and
produce the comprehensive **`docs/guides/03_guides/SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md`** with a
strict **PROD vs. DEV/TEST** separation. Fix documentation drift in the existing guides
(smallest diff — no code changes, no logic regressions).

## 2. Target files

| File | Action |
|---|---|
| `docs/guides/03_guides/SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md` | **create (new)** |
| `docs/guides/03_guides/GUIDE.md` | audit; fix drift only |
| `docs/guides/03_guides/GUIDE_Test_Environment.md` | audit; fix drift (simulator ports 8081–8084 → 8181–8184, smoke URL example) |
| `docs/guides/03_guides/GUIDE_Production.md` | audit; fix drift (Rev. 8 → Rev. 45: `test_credentials.md` is committed-by-design, compose :8090, LDAP/RBAC/prune topics) |
| `docs/guides/03_guides/LDAP_AUTH.md` | audit (cross-check only) |
| `docs/README.md` | index entry for the new matrix + fix stale planning-folder links |
| Sources to cross-reference | `Dockerfile`, `docker-compose.yml`, `docker/dev/docker-compose.yml`, `docker/dev/Dockerfile`(s), `.env.example`, `kino/config.php`, `phpcs.xml.dist`, `ruff.toml`, `tools/code_audit.py`, `simulations/` |

## 3. Assigned role

- Lead: `architecture/senior-principal-infrastructure-architect.md`
- Support: `quality-docs/senior-documentation-specialist.md`

## 4. Model tier

**Mid** (DeepSeek V4 Pro or Qwen4 Max only if needed) for the code↔guide cross-referencing
— **High-End required: No.** Justification: single-domain evidence gathering (grep-able
facts); no cross-system architectural reasoning.

## 5. Step-by-step checklist — COMPLETED 16.12.2026

- [x] Extract runtime facts from `Dockerfile` (extensions: mysqli, pdo_mysql, ldap, intl; `php:8.5-apache`; ini upload limits)
- [x] Extract PROD services from root `docker-compose.yml` (web+db, `ch_core` internal, `:8090` loopback, healthchecks, limits, log rotation)
- [x] Extract DEV services from `docker/dev/docker-compose.yml` (9 services incl. Rev. 45 `nextcloud-db`; profiles `tools`/`identity`/`nextcloud`/`office`/`talk`, preflight, initdb)
- [x] List Apache modules required (mod_php, headers, rewrite, deflate, expires) from `docker/apache-vhost.conf` + vhost docs
- [x] List MariaDB version/schema facts (MariaDB 11 prod / 11.4 dev, `cinehausdb.sql`, 33+1 tables, utf8mb4, DML-only app user)
- [x] List Python requirements (stdlib + `customtkinter`; `cwebp` optional for `optimize_images.php --apply`; docker CLI; pdftotext N/A)
- [x] Grep-verified PHP extension usage (no GD/Imagick/ZipArchive in `kino/`; simplexml RSS-only with fallback; curl in 8 files; openssl in secrets.php; mbstring in 10 files)
- [x] List external AI APIs (OpenAI-compatible endpoint configurable in admin; no local AI containers)
- [x] Write `SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md` (PROD vs. DEV/TEST, source-referenced)
- [x] Fix the verified drift: `GUIDE_Production.md` (gitignore claims, php version, :8090, AI containers, vhost), `GUIDE_Test_Environment.md` (ports 8181–8184, smoke URL, simulator UI, `--alle`), `docs/README.md` (moved-folder links, matrix entry, 5 files in 03_guides)
- [x] Update handoff + snapshot

## 6. Verification criteria

- Every matrix row cites its source file (path + line where applicable).
- PROD section contains **no** dev-only tool (no phpMyAdmin/LDAP/Nextcloud/simulators/Control Center).
- All markdown links in touched docs resolve (`grep` for relative paths; spot-check).
- `python3 tools/code_audit.py` exits 0 (no doc/style-gate regressions).
- No application code modified (`git --no-pager diff --stat` shows docs only).

## 7. Handoff duty

Update `chat_handoff/EXTERNAL_CHAT_HANDOFF.md` → Phase 01 DONE + snapshot; next: `02_phase_finops_calibration.md`.
