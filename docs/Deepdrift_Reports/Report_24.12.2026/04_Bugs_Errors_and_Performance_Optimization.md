# 04 — Bugs, Errors, Code Smells & Performance Optimization

> **Wave:** Deepdrift Audit · 2026-12-24 · Rev. 85 · English. **No code was modified by this
> audit** — every finding lists an actionable fix strategy for a future ACT slice (each slice
> closes the 8-gate loop per `workflows/05-vertical-slice-protocol.md`).

## 1. Bug register (verified via file inspection)

| ID | Sev | Finding | Evidence | Fix strategy |
|---|---|---|---|---|
| B-01 | High | `pos-simulator` build context does not exist | `dev_and_test/docker_containers/docker-compose.yml:439` → `../services/pos_payment_simulator`; real dir `dev_and_test/simulations/services/pos_payment_simulator` | change `build:` to `../simulations/services/pos_payment_simulator`; verify `docker compose --profile sim config -q` + `up -d --build` |
| B-02 | High | Public app-mode allowlist gaps | `app/includes/app_mode.php` `$public` lacks `fanshop`, `api_rev85`, `sso`, `sso_callback` | add to `$public` (and `admin`/`pos` lists as needed); add static test `test_rev85_modes` asserting membership; curl public-web :8081 `?seite=fanshop` |
| B-03 | Med | Dual container registries | web Sim Deck `cinema_control_lib.php` reads `tools_dev/stack_registry.json` (55); GUI reads `container_registry.json` (63) | make registry v2 the single source; generate legacy view from it or repoint Sim Deck; verify `test_cc_registry` + web deck row count = 63 |
| B-04 | Med | a11y sims grouped inconsistently | `docker-compose.sim.yml` env `SIM_GROUP=a11y`; `docker-compose.sim.labels.yml` maps them to subgroup `sim_foyer` | align labels (`sim_a11y` subgroup) or env; verify overlay parse test |
| B-05 | Med | Root prod compose unpinned minor | `docker-compose.yml` `image: mariadb:11` vs 11.4 elsewhere | pin `mariadb:11.4`; verify `compose config` |
| B-06 | Med | Dev-default secrets in ERP/IN compose | `erp-root-dev`, `erp-app-dev`, `dolibarr`, IN `APP_KEY=base64:AAAA…` | keep dev defaults but mark clearly + prod runbook must set real values (ops guide §4 Step 4); consider `${ERR:?}` failsafe in prod compose |
| B-07 | Med | Rev. 85 IAM wave docs/handoff stale | `09_HANDOFF_CHECKLIST.md` "ACT pending" while code landed | **status synced in this audit**; remaining: wave ADR tests |
| B-08 | Low | `seed_all.php` docblock stale | header lists 5 seeders (German); body chain has 10 | update docblock in next code slice; verify `php -l` |
| B-09 | Low | Broken doc links/paths | see `INTERFACES_AND_DEPRECATED_AUDIT.md` §4 | **repaired in this audit** (README, AGENT.md, docs/README, hub README) |
| B-10 | Info | 2 smoke deviations (seat data) | `smoke.sh` 47/49 | **client decision — do NOT "fix"** (AGENT.md §10) |
| B-11 | Med | S16 data gateway open | `CINEHAUS_DATA_MODE: direct` in dev+prod apps compose | finish write-gateway wave (flip per module to `service`); until then treat `ch_core`/DB creds as accepted risk with prod note |
| B-12 | Low | `.pytest_cache/` on disk | untracked, gitignored | erase locally anytime (not committed) |

## 2. Security review (flaws & hardening steps)

| ID | Sev | Finding | Hardening step |
|---|---|---|---|
| S-01 | Med | Dev default credentials reachable by compose defaults (ERP/IN/Dolibarr) | prod preflight must reject known dev strings; rotate in `.env.prod` |
| S-02 | Med | UI containers retain DB credentials (transitional) | complete S16; remove `KINO_DB_*` from UI containers + `ch_core` when gateway active |
| S-03 | Low | `:latest` images (`dolibarr`, `dozzle`) with pin-waivers | pin digest when upstream publishes semver; re-evaluate waivers each rev |
| S-04 | Low | LDAP `LDAP_TLS=false` in dev compose | documented dev-only; ensure prod guide mandates TLS; never expose ldap port |
| S-05 | Info | `admin_containers` dev page read-only, deprecated | keep route; ensure guard remains dev-only; no start/stop endpoints in web (confirmed) |
| S-06 | Info | Secrets model verified: `.env` only, live `config.php` gitignored, `test_credentials.md` gitignored, dev credentials fictional | keep; never echo env values in logs (`code_audit` secret gate) |
| S-07 | Med | `CINEHAUS_SERVICE_TOKENS` required in prod compose (`:?`) — good — but token strength not enforced at parse time | document ≥16 chars (`openssl rand -hex 24`); runtime check exists in internal API |

## 3. Code smells (inventory, no edits)

| Smell | Examples | Recommendation |
|---|---|---|
| Over-length source files (>350) | 24 files — see `INTERFACES_AND_DEPRECATED_AUDIT.md` §3 | split by responsibility during next touch: `auth.php` (731) → `includes/auth/{rbac,guards,roles}.php`; `api/index.php` (683) → handler includes per domain; `views/admin_system.php` (853) → partials; `seed_synthetic.php` (801) → per-module generators |
| Legacy German comments/strings in CLIs | `app/cli/seed_all.php` (docblock + runtime messages) | translate in next code slice (English mandate) |
| Stale seeder docblock | `seed_all.php` header says 5 seeders | update to 10-chain + optional synthetic |
| Router file size | `app/index.php` 482 lines (96 cases + titles + aliases) | acceptable by design; optional split of `titel()` map to `includes/route_titles.php` |
| Duplicate GUI lineage | `tools_dev/gui_tabs/` + `cinema_containercontrol/` | keep shim; drop `gui_tabs` only after registry unification |
| Sim duplication | 33 × identical generic server | consolidation (report 03) |
| Cache audit pending | `includes/query_cache.php` usage not measured | instrument hit/miss counters in Dev (`KINO_DEBUG=1`) |
| Portable SQLite artifacts | `_pycache_`/`__pycache__` in service dirs | already gitignored; no action |

## 4. Performance optimization plan

| Area | What to verify (Dev host) | Optimization step | Expected gain |
|---|---|---|---|
| Sim fleet footprint | `docker stats` over 38 sims | consolidation 38 → 6 | ≈ −560 MB RAM, −32 containers |
| Hot booking queries | `EXPLAIN` on `Auffuehrung`+`Reservierung`+`Platz`+`Sitzsperre` paths used by `screening`/`seats` | add composite indexes via guarded schema block if type=ALL; index `Sitzsperre` expiry (`GesperrtBis`) for sweep | fewer full scans on large datasets |
| Query cache | hit-rate of `query_cache.php` | enable for program/screening lists; TTL short (30–60 s) + bust on write | fewer repeated identical SELECTs |
| OPcache | `php -i | grep opcache` in web container | ensure `opcache.enable=1`, `validate_timestamps=1` dev / `0` + reload on deploy in prod via Dockerfile | 20–40 % PHP CPU reduction |
| Static asset weight | `du -sh app/assets/img`, CLI `optimize_images.php` | run optimizer, serve modern sizes, add `mod_deflate` (text) + far-future `Cache-Control` for versioned assets | faster first paint |
| JS payload | 15 modules loaded per page | `defer`/module lazy-load per page (menu, reveal, toast global; seats/pos/control only on their route) | smaller main bundle |
| Healthcheck churn | 38 sim healthchecks every 15 s | 6 consolidated checks | −84 % health polls |
| Webhook/mail crons | 5-min cron cadence | keep; add lock file to prevent overlap | stable background load |
| Prod DB exposure | db has no host port (prod) / internal dev | keep; use `db-debug` overlay only when needed | attack surface ↓ |
| Docker builds | layer order in `Dockerfile`/`dev_and_test/docker_containers/apache/` | COPY composer-free app last; cache apt/pdo layers | faster rebuilds |

## 5. Fix order & effort (future ACT slices)

| Prio | Items | Est. effort | Acceptance command(s) |
|---|---|---|---|
| **P0** | B-01 build path, B-02 allowlists, B-05 pin `mariadb:11.4` | ≈ 4 h 15 m | `docker compose config -q`; `unittest discover`; curl `?seite=fanshop` on public-web |
| **P1** | B-03 registry unify, B-04 labels, B-08 docblock, S-02 prep | ≈ 1 d 4 h | `test_cc_registry`; Sim Deck row count; `code_audit` rc 0 |
| **P2** | B-11 S16 gateway rollout, S-01 preflight hardening, performance table | per-module slices | `e2e_core_only.sh`; `verify_rev83.sh`; prod preflight |

## 6. Verification commands (reference)

```bash
bash dev_and_test/tests/quality_gate.sh
python3 dev_and_test/tools_dev/code_audit.py            # must exit 0
python3 dev_and_test/tools_dev/php_lint_fallback.py
python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'
bash dev_and_test/tests/smoke.sh http://localhost:8081
bash dev_and_test/tests/e2e_rev69_live.sh               # live probes exist as python e2e in e2e/
docker compose -f dev_and_test/docker_containers/docker-compose.sim.yml --profile sim config -q
```

## 7. Planned refactor register (added 2026-12-24)

| ID | Sev | Finding | Strategy |
|---|---|---|---|
| B-13 | Low | Schema filename `app/sql/cinehausdb.sql` not self-describing; new standard name proposed (`cinehaus_schema.sql`, final decision open) | dedicated rename slice: compose mounts, initdb script, `db-ensure-schema.sh`, `install_clean.php`, `demo.sh`, schema tests, docs; content unchanged; no deletion without explicit user approval (`DOCKER_AND_INFRASTRUCTURE.md` §8.3) |
| B-14 | Low | Web management cannot start/stop sim groups (currently read-only by design); operator wants admin start/stop per group | whitelisted group actions in `cinema_control` via dev-only bridge + CSRF + `audit()` (`DOCKER_AND_INFRASTRUCTURE.md` §8.1; report 05 §10.1) |
| B-15 | Low | ContainerControl GUI lacks docker-stack delete + clone for all compose projects | extend `actions.py` (start/stop/restart/delete, confirm + dry-run) + operator-overlay clone (`DOCKER_AND_INFRASTRUCTURE.md` §8.2; report 05 §10.3) |
| B-16 | Med | **GUI runtime crash observed 2026-12-24:** Tkinter callback exception in `customtkinter` `scaling_tracker.check_dpi_scaling` — `window.state()` called on a destroyed window (`AttributeError`/TclError after window close/redraw) when launching `cinema_containercontrol/cinema_containercontrol_gui.py` (Python 3.14 + customtkinter) | guard the scaling tracker (`winfo_exists()` before `state()`), pin the working customtkinter version or wrap `check_dpi_scaling` in a safe subclass; verify: launch → open/close a dialog → no traceback in console |

