# IMPLEMENTATION_STATUS — Rev. 46 Open-Topics Execution Tracker

> Wave: Rev. 46 (2026-12-17) · Basis: `00_DELTA_MASTER_BERICHT_KOMPLETT.md` +
> requirements in this folder · Order per approved Master Implementation Plan
> (Phase 1 → 6).
>
> **Legend:** `DONE` = implemented + local gates green · `DONE (host gate open)`
> = code/tests complete, Docker/PHP-host verification still required ·
> `BLOCKED` = waiting on a decision or host · `PENDING` = not started (next ACT session).
>
> Environment of this wave: no PHP binary and no Docker daemon on the working
> host → `php -l`, PHPStan, MariaDB import, smoke/E2E suites are **host gates**
> (documented below), static gates (`python3 -m unittest`, `code_audit.py`,
> `py_compile`, `bash -n`) ran locally and are green.

## Verification snapshot (this host, 2026-12-17)

| Gate | Result |
|---|---|
| `python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'` | **120 tests OK** |
| `python3 dev_and_test/tools_dev/code_audit.py` | **exit 0 (clean)** |
| `python3 -m py_compile dev_and_test/tools_dev/*.py dev_and_test/tests/*.py` | ok |
| `bash -n` over all `dev_and_test/**/*.sh` | ok |
| `php -l` sweep (needs `bash dev_and_test/tests/quality_gate.sh`) | **host gate — open** |
| PHPStan level 5 (`phpstan.neon`) | **host gate — open** (baseline note below) |
| DB import of `08_seed_media_and_test.sql` + admin login | **host gate — open** |
| Restore test / health probe / smoke / e2e_rbac / e2e_core_only | **host gate — open** |

## Phase 1 — Critical security & quick wins

| WP | Delta ID | Status | Evidence / files | Host gate |
|---|---|---|---|---|
| WP-1.0 | H-11 (part) | DONE | Symlink inventory + removal: legacy root paths `tools`, `tests`, `simulations`, `docker/dev` **deleted** (user decision 17.12.2026, `requirement_dev_test_consolidation.md` FR-1/FR-3); canonical `dev_and_test/` only; callers switched to canonical paths; test `test_legacy_compat_symlinks_removed` | — |
| WP-1.1 | K-1 | DONE (host gate open) | `request_is_https()`, `session_cookie_secure()` in `kino/includes/auth.php`; `KINO_SECURE_COOKIES` in `.env.example`; docs `GUIDE_Production.md`; tests `test_phase1_security_static.py` | `X-Forwarded-Proto: https` → `Set-Cookie … Secure` live check |
| WP-1.2 | K-2 | DONE (host gate open) | `kino/api/index.php`: `API_LOCK_THRESHOLD/WINDOW`, `api_locked()`, `api_reset_failures()`, `api_audit()`, lock check before token compare, `auth` failure logging; test `api_bruteforce_test.php` + `api_probe.php` | run `php dev_and_test/tests/api_bruteforce_test.php` |
| WP-1.3 | K-3 | DONE (host gate open) | `route_guard()` + `seiten_recht_map()` in auth.php; router call in `kino/index.php` before any output; default-deny for unregistered `admin_*`; shell branch no longer guards | `bash dev_and_test/tests/e2e_rbac.sh` + `e2e_admin_shell.sh` |
| WP-1.4 | H-8 | DONE | `Dockerfile` php:8.5 pinned; `kino/index.php` comment 8.6→8.5; `config_check.php` PHP version check | run `php kino/cli/config_check.php` |
| WP-1.5 | H-6 | DONE (host gate open) | `ki_chat()` extracts/logs runtime `error.message`, admin-reportable message; chat endpoint shows detail to staff only (`ist_personal()`) | test case "Modell nicht geladen" on host |
| WP-1.6 | H-5 | DONE | `api_fehler()` + `chat_fehler()` emit `{error:{code,message}}` (legacy `fehler`/`code` kept); `openapi.yaml` v1.6.0 + `ErrorEnvelope`; `contracts/api_v1_error.json`; tests | smoke error-format check on host |
| WP-1.7 | K-4 | DONE (host gate open) | `dev_and_test/tests/restore_test.sh`; cron + restore docs in `GUIDE_Production.md` §C.1/C.2; `current_state.md` residual risk fixed | run `bash dev_and_test/tests/restore_test.sh` |
| WP-1.8 | K-5 | DONE | Missing G1 deliverables **found** in `docs/01_project_topics/archive/2026-12_system-blueprints-rev42/` (00–09); `MASTER_PROJECT_PLAN.md` §1 + `current_state.md` refs corrected; gate rule documented | — |
| WP-1.9 | M-11 | DONE | `current_state.md` stats re-measured (841 files), residual risks corrected, archive paths; `AGENT.md` repository map (MVC split, 23 endpoints) | — |
| WP-1.10 | G-6 | DONE | Retention defaults already in `kino/cli/prune.php` + `Konfiguration`; durations documented in `kino/views/privacy.php` and cron in `GUIDE_Production.md` | — |

## Phase 2 — Dev/Test consolidation & quality gates

| WP | Delta ID | Status | Evidence / files | Host gate |
|---|---|---|---|---|
| WP-2.0 | H-11 | DONE (host gate open) | `stack_registry.json` synced with compose (added `nextcloud-db`); `preflight.sh` validates `docker compose config`; compat symlinks removed + all callers switched to canonical `dev_and_test/` paths (75 files path-swept; `integrations.php` resolves `dev_and_test/docker_containers/integrations.json`; `e2e_rbac.sh` CSV next to script; stack tests import from `tools_dev`); no broken symlinks (`test_phase2_foundation_static.py`) | `bash dev_and_test/docker_containers/bin/preflight.sh` → 0 errors |
| WP-2.1 | H-4 | DONE (host gate open) | `dev_and_test/tests/quality_gate.sh` (php -l sweep, bash -n, py_compile, code_audit, PHPStan); `phpstan.neon` (level 5, paths kino); `AGENT.md` §5 | run quality gate on PHP 8.5 host; generate `phpstan-baseline.neon` if needed |
| WP-2.2 | G-3 | DONE | `.github/workflows/ci.yml`: static job extended (bash -n) + new `php-gates` job (setup-php 8.5, php -l sweep, phpstan) | first CI run |
| WP-2.3 | H-7 | DONE (host gate open) | `dev_and_test/tests/health_probe.sh`; alarm thresholds documented (`GUIDE_Production.md` §C.3, incl. `api_lockout` alert) | cron test on host |
| WP-2.4 | G-4 | DONE (already present) | `kino/cli/seed_synthetic.php` is generator-based, deterministic, idempotent band 50000–79999, removable in one transaction (Rev. 39) — verified, no code change needed | seed run on host |

## Phase 3 — Identity, LDAP & Mail ADR

| WP | Delta ID | Status | Evidence / notes |
|---|---|---|---|
| WP-3.0 | H-12 | BLOCKED (host) | LDAP/Nextcloud live probes need the Docker host (`ldapwhoami`, `ldapsearch`, NC login); `test_credentials.md` §0/7 is the matrix source. Run on host: docker identity profile + `bin/nc-provision.sh` |
| WP-3.1 | H-12 | DONE (decision escalated) | `docs/02_architecture_and_design/ADR-001-mail-stack.md` — status **PROPOSED** (Option B recommended); decision pending owner because it adds a new external service + changes the integration-flag contract (AGENT.md §10) |

## Phase 4 — Content: media, seed & film catalog

| WP | Delta ID | Status | Evidence / files | Host gate |
|---|---|---|---|---|
| WP-4.0 | M-6 | DONE (host gate open) | 9 WebP posters in `kino/assets/img/posters/` (800×1200, 19.6–28.1 KB each, 236 KB total) generated by `dev_and_test/tools_dev/generate_test_posters.py` (deterministic, tier-1); `kino/sql/08_seed_media_and_test.sql` (films 100–108 DE+EN, screenings 200–217, Master Admin `admin@ki-cinehaus.local` argon2id / test pw `Admin!Test2026`, verification SELECTs); `poster.php` accepts `assets/img/posters/`; `test_credentials.md` §8.1; tests `test_phase4_media_static.py` (incl. argon2 verify) | import seed twice (idempotent), login admin, poster 404 check |
| WP-4.1 | M-5 | DONE (host gate open) | Research 17.12.2026 (Wikipedia 2026/2027 lists + film infoboxes): `09_castcrew_migration.sql` (+`_down`) — `CastCrew`/`FilmCastCrew`/`SpecialCastCrew` (i18n, FKs); `10_seed_film_expansion.sql` — 16 verified real films IDs 109–124 (9 running Mar–Nov 2026: Spider-Man: Brand New Day, The Odyssey, Project Hail Mary, The Hunger Games: Sunrise on the Reaping, Toy Story 5, Michael, The Devil Wears Prada 2, Verity, Digger; 7 upcoming 2027), 5 franchises IDs 6–10 (Star Wars, Pirates of the Caribbean, Toy Story, The Hunger Games, Spider-Man), 10 archive completions 125–134, 18 screenings 300–317, 5 personalities (Lucas, Ford, Holland, Depp, Hanks, DE+EN); `includes/personalities.php` (EN fallback); archive filter `person=`; film detail + special surface; API `persoenlichkeiten` + film detail field; openapi 1.8.0; tests `test_phase4_catalog_m4_static.py` | import 09+10 twice (idempotent), check archive `?reihe=6` & API `persoenlichkeiten` on host |
| WP-4.2 | M4 | DONE (host gate open) | `cinehausdb.sql`: guarded `gaestebuch.Status` enum + one-time legacy approval, `UQ_Gaestebuch_UserFilm`, `IDX_Gaestebuch_Film_Status`; `write_review` film-rating flow (login-only, 1–5 stars, idempotent upsert, rate-limit 5/10 min, audit, pending); film detail aggregate (avg/count, approved only) + rating link; program cards aggregate; `reviews` approved-only; `admin_guestbook` moderation (approve/reject + audit); API `film_ratings?film=<id>`; `gdpr_delete.php` anonymises gaestebuch; seeds 06/cinehausdb approved; tests `test_phase4_catalog_m4_static.py` | import cinehausdb/06 on host, submit rating → pending → approve → aggregate/API check |

## Phase 5 — Mail infrastructure (M-8 / M-9)

| WP | Delta ID | Status | Blocker |
|---|---|---|---|
| WP-3.2 | H-12 Mailcow | DONE (Rev. 49) | Owner decision: Mailcow komplett entfernt (ADR-001 Option C). Registry row, executor/model/GUI, `iam_sync.php --mailcow` + `iam_mailcow*`, LDAP `svc_mailcow`, `dev_and_test/docker_containers/mailcow/`, `MAILCOW_*` env keys, docs and tests removed. |
| WP-5.0 | M-8 Stalwart | BLOCKED | ADR-001 ACCEPTED (Option C, Rev. 49); Stalwart bleibt geplant — integration-flag contract change (`integration_enabled('mail')`) + AGENT §10 decision |
| WP-5.1 | M-9 Webmail | BLOCKED | WP-5.0 + webmail client choice (JMAP vs IMAP) |

## Phase 6 — i18n, extended testing & remaining features

| WP | Delta ID | Status | Notes |
|---|---|---|---|
| WP-6.0 | H-10 English mandate | PENDING (blocked: git rule) | Rename series needs `git mv` — forbidden for the AI (AGENT.md §11c); dedicated session on the user's Git host. GitHub scaffolding (CONTRIBUTING/SECURITY/CODE_OF_CONDUCT) not yet added |
| WP-6.1 | M-7 M5 tests + external APIs | PARTIAL — DONE (host gate open) | `kino/includes/tmdb_client.php` (cache TTL 24 h, 300 ms rate limit, stale-cache fallback, `['ok','data','error']`, never throws); E2E checkout/archive/RBAC suites already exist (`checkout_chain_test.php`, `e2e_*`); CI job exists; tmdb tests in `test_phase6_features_static.py` | TMDB live call + E2E on host |
| WP-6.2 | H-9 chat intents | DONE (host gate open) | `chat_endpoint.php`: whitelisted `aktion` object (`kombi_vorschlag` / `reservierung_start`, DE/EN labels, no autonomous booking); `chat.js`: `ch-chat-aktion` link-chip rendering with whitelist check; tests `test_phase6_features_static.py` | chat smoke on host |
| WP-6.3 | M-2 webhooks retry | DONE (host gate open) | `WebhookQueue` table (FK Webhook, due index); `webhooks.php`: `webhook_einreihen/zustellen/ereignis/queue_abarbeiten` + backoff 5/15/45/120 min (max 5 tries); cron: `reservierung_storniert` event + queue processing; `admin_films`: `film_geaendert` hook; tests | run `php dev_and_test/cli` cron on host (webhook target) |
| WP-6.4 | M-1 CINEHAUS Lite | DONE (doc + registry) | Lite MVP module list in `future_saas_cinema_website.md` §2a + `stack_registry.json` `lite` block (`modules_core`, `modules_optional`, `tenant_flag CINEHAUS_INTEGRATION_LITE`) | — |
| WP-6.5 | M-4 poster upload whitelist | DONE (host gate open) | Whitelist + 5 MB check already existed (Rev. 12); added `poster_upload_verarbeiten()` (GD: max 1200 px, re-encode → EXIF-strip) called after both upload paths in `admin_films`; SVG/AVIF unchanged; tests | upload test on host |
| WP-6.6 | M-3 hall colour chip | DONE (verified) | `views/seating_chart.php` already renders `saal_farbchip()` per hall (Rev. 20) — delta status TEILWEISE was stale; test asserts usage | visual check on host |

## Host-gate runbook (Docker/PHP host)

```bash
# 1) Quality gate (PHP 8.5 available)
bash dev_and_test/tests/quality_gate.sh
#    PHPStan baseline on first run if needed:
#    curl -fsSL -o phpstan.phar https://github.com/phpstan/phpstan/releases/latest/download/phpstan.phar
#    php phpstan.phar analyse --no-progress -c phpstan.neon --generate-baseline

# 2) Dev stack + seed 08 (idempotent)
cd dev_and_test/docker_containers && bash bin/preflight.sh && docker compose up -d --build
cd ../../.. && sudo mariadb -u root < kino/sql/08_seed_media_and_test.sql   # twice = 0 dupes
#    or: docker exec -i cinehaus-db sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD"' < kino/sql/08_seed_media_and_test.sql

# 3) Runtime suites
php dev_and_test/tests/api_bruteforce_test.php
bash dev_and_test/tests/restore_test.sh
bash dev_and_test/tests/e2e_core_only.sh
bash dev_and_test/tests/e2e_rbac.sh
bash dev_and_test/tests/smoke.sh http://localhost:8081        # baseline 47/49
KINO_API_TOKEN=... bash dev_and_test/tests/health_probe.sh
```

## Known limitations of this wave

- No PHP/Docker on the working host → PHP syntax/lint and all DB/runtime
  assertions are **UNVERIFIED** locally; they are wired into
  `quality_gate.sh`/CI and the runbook above.
- PHPStan level 5 over the whole legacy `kino/` tree will likely need a one-time
  `phpstan-baseline.neon` (procedure documented in `phpstan.neon`).
- ADR-001 is PROPOSED only — M-8/M-9 remain blocked until the owner decides.

