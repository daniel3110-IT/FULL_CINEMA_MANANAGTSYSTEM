# 05 — MASTER IMPLEMENTATION PLAN (Phases P1–P3)

> **Roles:** *All Leads* · **Executor:** ACT-mode implementation agent (`deepseek/deepseek-v4.1-flash-1214`)
> **Cycle:** 2026-12-19 · HEAD `65809c2`
> **Sequencing rule:** a phase starts only when the previous phase's gates are green. **[OWNER]** items require the human (Git operations, host runs, product decisions). A task is DONE only with recorded proof (`06` §4); "host gate open" ≠ DONE.

---

## 0. Execution status — Rev. 52 (2026-12-20)

**Phase P1 executed and verified against the live Docker stack** (`00` §0 has the gate table).

| Task | IDs | Status | Proof |
|---|---|---|---|
| P1-1 | B-01 | ✅ DONE | `views/seats.php` posts `screening` / `modus=combo` / `seats`, action carries `modus=combo`; `e2e_booking_form.sh` → 9/0; `test_booking_contract_static.py` |
| P1-2 | B-02, D-01, D-03 | ✅ DONE — option (a) | `cinehausdb.sql` 1772 → 1950 lines, guarded DDL + seeds of `03`/`09`; live import **twice** = no-op; **35 → 39 tables**; API `persoenlichkeiten` returns real rows; `test_schema_completeness.py` |
| P1-3 | B-03 | ✅ DONE | single-parameter LIKE + `SUBSTRING_INDEX`/`REGEXP` + no `X` fallback; live `B-2026-30275`, `…30276`, `RE-2026-30240`; `test_numbers_static.py` |
| P1-4 | B-04, B-05, Q-1, Q-2 | ✅ DONE (B-04, B-05, Q-1, Q-2 in `numbers.php`) | `errorInfo[1] === 1062` in `controllers/seats.php` + `cli/seed_test_data.php`; `$belegteZeile`; dead ternary collapsed (`auth.php:323`); explicit `$zeile['mx'] ?? 0`. Q-2 in `api/index.php`/`chat_endpoint.php`/`admin_films.php` still open (P2) |
| P1-5 | S-01, B-14 | ✅ DONE | 3 vhosts: `<DirectoryMatch>` + `<FilesMatch \.sql>` (live `sql/*` 403), prod `X-Frame-Options SAMEORIGIN`, CSP `frame-ancestors 'self'`, YouTube frame-src removed |
| P1-6 | S-02, B-16 | ✅ DONE | LDAP JIT only on `LdapUid`/`AuthQuelle='ldap'`, local `$`-hash rows never adopted, e-mail conflict fails closed; deterministic `ORDER BY (Email = ?) DESC, ID_Benutzer` |
| P1-7 | B-06 | ✅ DONE | enum + `titel()` + JSON route; live **200** `{"vorschlaege":[…4…]}`; smoke marker added |
| P1-8 | B-07, B-08 | ◐ B-07 DONE · B-08 deferred by owner policy | simulator URL/port/network contract fixed and live-verified; B-08 stays gated (`zahlung_anbieter=keine`, `zahlung_modus=simulation`) |
| P1-9 | S-07, H-1…H-5, H-9 | ◐ PARTIAL | `*.bak` already untracked; `Films`, root `stalwart_service.py`, LDAP ACL backup, `git rm --cached` → P2 |
| P1-10 | B-19, S-06 | ✅ DONE | prod compose: `stalwart_data`/`stalwart_config` named volumes + `127.0.0.1:` ports |
| P1-11 | S-03, S-04, S-05, Q-6 | ◐ S-03 + S-05 DONE | token header-only (live 401/200), SVG uploads removed; S-04 throttle work + Q-6 session regeneration → P2 |
| + runtime | N-01, N-03, N-04, N-05, DV-2, DV-10 | ✅ DONE | `WebhookQueue` restored by re-import, simulators on `cinehaus_integration` with `818x:808x`, `.github/workflows/ci.yml` created, `smoke.sh` honours `KINO_DB_HOST`, `coturn` removed |

**Definition of Done honoured:** every ✅ row above has a recorded command + output in `00` §0 / `02` §0 / `03` §0 / `07` §0. Nothing is marked DONE on static evidence alone where a runtime gate exists.

## Phase 1 — Stabilization & Critical Bug/Security Fixes

| Task | IDs | File(s) | Change | Acceptance |
|---|---|---|---|---|
| **P1-1** | B-01 | `kino/views/seats.php` | `:87` `name="screening"`; `:89` `value="combo"`; `:91` `name="seats"` (keep `id="sitze-auswahl"`) | static contract test (`08` §4.1) green; host: POST `seats=1-1` → success alert |
| **P1-2** | B-02, D-01, D-03 | `kino/sql/cinehausdb.sql`, `dev_and_test/docker_containers/initdb/05_cinehausdb.sh` (or new `kino/cli/migrate.php`) | **[OWNER decision first]** (a) merge guarded DDL+seeds of `03`/`09` into `cinehausdb.sql` (recommended), or (b) adopt numbered migrations + runner | fresh import: 4 missing tables exist, `?seite=archive` → 200; import twice idempotent |
| **P1-3** | B-03 | `kino/includes/numbers.php:21-27` | single-parameter LIKE `CONCAT(?, '-%')` with `[$prefix.'-'.$jahr]` | static test (`08` §4.2); host: 8 bookings → `B-YYYY-00001…00008`, no `X` |
| **P1-4** | B-04, B-05, Q-1, Q-2 | `kino/controllers/seats.php:152,265,311`, `kino/cli/seed_test_data.php:280`, `kino/includes/auth.php:323,387`, `kino/api/index.php:100,194` | `(int)($e->errorInfo[1] ?? 0) === 1062`; loop var `$belegteZeile`; collapse dead ternary; explicit fetch `(int)($row['n'] ?? 0)` | `grep -n '$b =' controllers/seats.php` → only `:65`; static tests; `php -l` in CI |
| **P1-5** | S-01, B-14 | `docker/apache-vhost.conf`, `dev_and_test/docker_containers/apache/cinehaus-dev.conf`, `docker/local-apache/cinehaus.local.conf` | add `<DirectoryMatch>` deny for `sql\|backups\|receipts\|knowledge\|contracts\|cli\|includes\|_data_store`; align XFO/CSP to `SAMEORIGIN` + `frame-ancestors 'self'`; drop unused youtube frame-src | host gate: `curl -o /dev/null -w '%{http_code}' …/sql/cinehausdb.sql` → 403; receipts iframe renders |
| **P1-6** | S-02, B-16 | `kino/includes/auth_ldap.php:111-133`, `kino/controllers/login.php:62` | never adopt a `Rolle='kunde'` row with a local `$` hash by `Name`/email; require `LdapUid` match or create fresh; deterministic `ORDER BY (Email = ?) DESC, ID_Benutzer` | static test asserts the guard; host LDAP login drill (G-2) |
| **P1-7** | B-06 | `kino/index.php:110-113,170,231` | add `ChatVorschlaege = 'chat_vorschlaege'` case + `titel()` arm + route in the JSON condition | `curl …?seite=chat_vorschlaege` → 200 JSON |
| **P1-8** | B-07, B-08 | `kino/includes/payments.php:57,168-169`, `kino/includes/mail.php:25`, `kino/views/admin_system.php` | `host.docker.internal:818{1,2,3,4}` defaults; `requires_capture → 'ausstehend'`; live gate `zahlung_live_aktiv` + banner | status-map unit test; checkout chain green (host) |
| **P1-9** | S-07, H-1…H-5, H-9 | `.gitignore`, root tools, `kino/assets/img/poster/*` | extend `.gitignore` (`*.bak`, `kino/cache/`, `data/`, `config/*.json`, `ldap/acl/*backup*`), remove `kino/config.php` ignore line; move Stalwart tools → `dev_and_test/tools_dev/stalwart/`; delete `Films`, `.bak` files; **[OWNER]** `git rm --cached` + history purge | `git status --short` clean of artifacts; grep proves no tracked dump/backup |
| **P1-10** | B-19, S-06 | `docker-compose.yml:96-113` | named volumes `stalwart_data:/var/lib/stalwart` + `stalwart_config:/etc/stalwart`; prefix Stalwart ports with `127.0.0.1:` | `docker compose -f docker-compose.yml config -q`; container restart keeps state (host) |
| **P1-11** | S-03, S-04, S-05, Q-6 | `kino/api/index.php:143`, `kino/api/ai.php:38`, `kino/includes/auth.php:380-388,91-96`, `kino/controllers/admin_films.php:78-84`, `kino/controllers/admin_gallery.php:26`, `kino/controllers/chat_endpoint.php:163-171` | token header-only (+ deprecation log); IP sliding window beside email key for login and chat_send; ban SVG uploads; `session_regenerate_id(true)` after timeout unset | static tests; `api_smoke.php` with header token (host) |

**Phase-1 gate:** `python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'` green · `python3 dev_and_test/tools_dev/code_audit.py` exit 0 · CI `php-gates` green · record command + output per task.

---

## Phase 2 — Structural Refactoring, Testing & Documentation Sync

| Task | IDs | Scope | Acceptance |
|---|---|---|---|
| **P2-1** | DV-1, DV-2, DV-7 | new `dev_and_test/bin/verify_all.sh` (`03` §3.1) + CI `runtime-gates` job (`03` §3.2) + prod `compose config -q` gate | script prints PASS/FAIL/SKIP table; CI job valid YAML; first run green or documented baseline |
| **P2-2** | QE | fix `code_audit.py:34-54` scope (`kino/controllers/*.php`, `kino/views/*.php`, `kino/includes/*.php`, `kino/api/*.php`); add static suites `08` §4.1–4.3 + DOM test §4.4 + concurrency test §4.5 | unittest green; audit exit 0 on the widened scope (fix or baseline any new findings) |
| **P2-3** | DV-1, DV-8 | **[OWNER + Agent runbook]** host gate run (`05` §4); generate & commit `phpstan-baseline.neon` | recorded outputs in the requirement/completion report |
| **P2-4** | B-09…B-18 | medium bug batch per `02` §6 | targeted static tests + host gates |
| **P2-5** | Q-3…Q-10 | quality batch per `02` §7 (`curl_close` sweep, `e()` signature, EMULATE_PREPARES=false, .env loader, AES-GCM, ki_post connect timeout, unsigned-webhook warning) | `php -l`, PHPStan clean on touched lines; e2e green after EMULATE change (host) |
| **P2-6** | D-01…D-20 | docs truth-sync: root docs (`AGENT.md`, `README.md`, `DOCUMENTATION.md`, `PLAN.md`, `MASTER_PROJECT_PLAN.md`, `PROJEKT_ROADMAP.md`), `docs/README.md`, `current_state.md`, `design_analysis.md`, `finops/ledger.md`, `flach/SECURITY_AUDIT.md`; **[OWNER]** `Open_New_Topics.md` `[PROCESSED]`, CONTRIBUTING/SECURITY scaffolding | `grep -rn "00_future_project\|01_project_requirements\|KI_PROJECT_TEMPLATES\|docker/dev/"` → only archive/historical hits; table count stated once |
| **P2-7** | structure | poster-dir consolidation ADR (`media/poster` canonical); template copies → pointer READMEs; remove `coturn` from `docker_proxy.py:49,64` + registry; fix LAMP vhost `KINODB` name (`docker/local-apache/cinehaus.local.conf:31`); fix `nextcloud` comment drift | diff limited; `code_audit.py` exit 0; JSON registry parses |
| **P2-8** | UI-2, UI-4…UI-7 | breakpoint single source; poster 2:3 cards; booking success alert (payment status + `$belegFehler` + number); double-submit/PRG; seat ARIA; focus trap | DOM test green; screenshot evidence; breakpoint inventory updated |

---

## Phase 3 — Future Feature Expansion & Scaling

Sequenced by dependency (full blueprints: `09`):

| Order | Feature | Prerequisite gate |
|---|---|---|
| 1 | **F-03** transactional number service (GoBD) | P1-2, P1-3, P1-4 |
| 2 | **F-04** real payment flows (PayPal approve/capture redirect, Stripe confirmation, refunds, webhook reconciliation) | P1-8, P1-11, owner compliance decision |
| 3 | **F-05 / F-06 / F-07** streaming chat + intent deep-links; RAG dimension guard + cache invalidation; unified AI gateway | P1-7, Q-9, B-12 |
| 4 | **F-08 / F-09** observability pack (`/healthz`, structured logs); performance layer (OPcache, CONNECTTIMEOUT, ETag, WebP pipeline, member-expiry cron) | P2-1, B-17 |
| 5 | **F-10 / F-11 / F-12** POS expansion + QR check-in; membership renewal/dunning automation; Stalwart + newsletter | F-03, F-04, P1-10 |
| 6 | **F-13 / F-14 / F-15** TMDB sync cron; typed module registry + internal event bus; a11y pass + theme switcher | P1-2, P2-8 |
| 7 | **F-16** SaaS/multi-tenant outlook | all above (strategic) |

Each Phase-3 feature needs: updated `09` status, static tests, host gate, and a FinOps tier (Low/Mid — no frontier model without explicit approval).

---

## 4. Host-gate runbook (P2-3, **[OWNER + Agent]**, needs PHP 8.5 / Docker)

```bash
# 0) static gates (any host with Python 3)
python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'
python3 dev_and_test/tools_dev/code_audit.py
# 1) PHP gates (needs php 8.5 + phpstan.phar or vendor/bin/phpstan)
bash dev_and_test/tests/quality_gate.sh
# 2) dev stack
bash dev_and_test/docker_containers/bin/preflight.sh && (cd dev_and_test/docker_containers && docker compose up -d --build)
# 3) schema — full import incl. migrations until B-02 is fixed (twice = idempotency)
sudo mariadb -u root < kino/sql/cinehausdb.sql
for f in 03_archive_migration 09_castcrew_migration 04_archive_seed_films 05_archive_seed_users \
         06_archive_seed_reviews 07_archive_seed_transactions 08_seed_media_and_test 10_seed_film_expansion; do
  sudo mariadb -u root < "kino/sql/${f}.sql"; done
php kino/cli/seed_all.php
# 4) runtime suites
php dev_and_test/tests/api_bruteforce_test.php
bash dev_and_test/tests/e2e_core_only.sh && bash dev_and_test/tests/e2e_rbac.sh
bash dev_and_test/tests/smoke.sh http://localhost:8081        # baseline 47/49 (2 known seat-data deviations)
KINO_API_TOKEN=… bash dev_and_test/tests/health_probe.sh
bash dev_and_test/tests/restore_test.sh
# 5) booking form + sequence (new tests, P1)
bash dev_and_test/tests/e2e_booking_form.sh                    # B-01
php dev_and_test/tests/test_number_sequence.php               # B-03
```

Record each command + exit code + key output in the completion report. Stop after two failures of the same gate (C-4, `06`).

---

## 5. Appendix — prior cycle F1–F7 plan disposition (2026-12-18 → 2026-12-19)

| Prior phase | Prior scope | Status | Re-issued as |
|---|---|---|---|
| F1 | BUG-1/2 + Q-1/Q-2 correctness quick wins | ⛔ never executed (B-1→B-05, B-2→B-04 still open) | P1-4 |
| F2 | hygiene & git cleanliness | ◐ only `kino/backups/` untracked; rest open | P1-9 |
| F3 | verification infrastructure (`verify_all.sh`, CI runtime job, DOM test, static tests) | ⛔ none built | P2-1, P2-2 |
| F4 | close the open host gates | ⛔ never run | P2-3, §4 runbook |
| F5 | security & payment hardening (BUG-3/4, S-2…S-7) | ⛔ open → now B-07/B-08, S-03…S-06 | P1-8, P1-11 |
| F6 | UI/UX completion (breakpoints, poster cards, mobile, a11y) | ◐ Rev-48 committed; specs open | P2-8 |
| F7 | documentation truth-sync & open decisions | ⛔ open → D-01…D-20 | P2-6 |


