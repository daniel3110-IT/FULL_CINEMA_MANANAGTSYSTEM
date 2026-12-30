# 00_OPEN_TOPICS — Rev. 71 Architectural Expansion (Plan Index)

> ⚠ **Historical note (Rev. 83):** the six `SPEC_*.md` files referenced below were
> archived after implementation — the links are kept for traceability only.

> **Baseline:** 2026-12-22 · **Wave:** Rev. 71 · **Language:** English · **Tier:** T3
> **Phase:** ACT complete — Waves 1–6 implemented (S1–S12); live Dev-host gates are operator steps (see §7).
> **Slice gates:** [`../../../workflows/05-vertical-slice-protocol.md`](../../../../workflows/05-vertical-slice-protocol.md)

## 1. Specification files

| # | File | Domain |
|---|---|---|
| 1 | [`SPEC_cinema_control_center.md`](SPEC_cinema_control_center.md) | `?seite=cinema_control` standalone admin UI + Simulator Control Deck |
| 2 | [`SPEC_rbac_roles_and_ldap.md`](SPEC_rbac_roles_and_ldap.md) | Extended roles, permissions, LDAP sync |
| 3 | [`SPEC_massive_seed_data_engine.md`](SPEC_massive_seed_data_engine.md) | 5,000–8,000 account seed pipeline + catalog + ERP data |
| 4 | [`SPEC_dev_containers_and_simulators.md`](SPEC_dev_containers_and_simulators.md) | Simulator mesh (32 sims), MQTT, Dozzle, ERP containers |
| 5 | [`SPEC_nextcloud_and_erp_integration.md`](SPEC_nextcloud_and_erp_integration.md) | Nextcloud folders/roles/calendar + Dolibarr/InvoiceNinja/Inkvoice |
| 6 | [`SPEC_control_gui_upgrade.md`](SPEC_control_gui_upgrade.md) | `cinehaus_control_gui.py` overhaul |

## 2. Activated roles & skills (from `00_AI_PROJECT_TEMPLATES`)

| Role / Skill | Used for |
|---|---|
| `architecture/senior-principal-software-architect` | overall boundaries, route/API design |
| `engineering/senior-software-engineer` | PHP routes, controllers, views, CLIs |
| `engineering/senior-devops-engineer` | compose files, profiles, inter-container mesh |
| `engineering/senior-infrastructure-engineer` | LDAP, ERP containers, Nextcloud provisioning |
| `design-ux/senior-ui-ux-designer` | Cinema Control Center dark-mode aesthetic |
| `engineering/system-scripting-specialist` | seed engine, Python GUI |
| `quality-docs/security-hardening-auditor` | RBAC gates, fail-closed review |
| `quality-docs/senior-documentation-specialist` | spec structure |
| `skills/spec-writing`, `skills/cross-platform-scripting`, `skills/universal-tool-onboarding` | authoring / scripts / new simulator onboarding |

## 3. Wave / slice plan (Act Mode)

Each slice is one vertical slice: implement → unit-test → integration-test →
UI-verify (if UI) → regression-check. No next slice while a gate is red.

| Wave | Slice | Specs | Depends on |
|---|---|---|---|
| W1 | S1 RBAC roles + permissions seed + `seiten_recht_map()` + tests | 2 | — |
| W1 | S2 `cinema_control` route + permission + blank scaffold | 1 | S1 |
| W2 | S3 Compose: mqtt + dozzle + erp profile services, flags | 4, 5 | — |
| W2 | S4 Control GUI: grouped layout + health/port + tabs scaffold | 6 | — |
| W3 | S5 Cinema Control — Live Operations (tiles, hardware, KDM, HVAC, emergency, handover) | 1 | S2 |
| W3 | S6 Cinema Control — Sim Deck (matrix, chaos, load, overrides) | 1 | S2, S3 |
| W4 | S7 `seed_massive.php` (customers, staff, catalog, concessions) | 3 | S1 (roles) |
| W4 | S8 Simulator base image + priority sims (hardware/chaos/gate/pos) | 4 | S3 |
| W5 | S9 Remaining simulators + `simctl.sh` groups + stack_registry | 4 | S8 |
| W5 | S10 Nextcloud provisioning + calendars + ERP traversals | 5 | S3, S7 |
| W6 | S11 GUI Scenarios/Seeds/Logs/QuickLaunch + presets | 6 | S4, S8, S10 |
| W6 | S12 Full regression sweep (`unittest discover`, `code_audit`, lint, static tests) | all | all |

## 4. Gates per slice (commands)

```bash
php -l <touched.php>                                  # PHP syntax
bash -n <touched.sh>                                  # shell syntax
python3 -m py_compile <touched.py>                    # Python syntax
python3 dev_and_test/tools_dev/code_audit.py          # repo gate (must exit 0)
python3 dev_and_test/tools_dev/php_lint_fallback.py kino
python3 -m unittest discover -s dev_and_test/tests -p 'test_rev71_*.py'
```

## 5. Guardrails (all slices)

- Single schema file: `app/sql/cinehausdb.sql` with guarded idempotent blocks only.
- New tables in this wave: `KDM`, `SaalSensor`, `BetriebsUebergabe`, role/permission
  seed rows — additive, `IF NOT EXISTS` / `information_schema` guarded.
- Files ≤ ~350 lines; targeted diffs; new dev/test assets under `dev_and_test/`.
- English code/docs; German only inside quoted UI labels and DB values.
- Dev/Test only — no production path (`AGENTS.md` §2e); secrets only in `.env`.
- Simulator fleet is profile-gated with `restart: "no"`; no autostart.

## 6. Known open questions (to confirm before/during Act)

1. Simulator build order: all 32 in S8/S9, or a priority subset first?
2. ERP: all three (Dolibarr, Invoice Ninja, Inkvoice) in S3, or Dolibarr first?
3. Seed baseline: 5,000 default (8,000 selectable) — confirmed in spec §2.
4. LDAP: keep OpenLDAP (existing) — LLDAP not added (not in the six specs).
5. RESOLVED (implementation): the schema already has 8 employee roles — the RBAC
   wave extends them with new permission bindings instead of adding duplicate
   roles (see `SPEC_rbac_roles_and_ldap.md` §2–§3).

## 7. Progress log

| Wave | Slice | Status |
|---|---|---|
| W1 | S1 RBAC permissions seed + `seiten_recht_map()` + `darf_schreiben()` + test | implemented (`test_rev71_rbac_static.py`) |
| W1 | S2 `cinema_control` route + enum/title + page/controller/view + standalone shell + nav | implemented (scaffold; tabs + hall tiles) |
| W2 | S3 Compose: mqtt + dozzle + erp (Dolibarr, Invoice Ninja — **no Inkvoice**) + sim-fleet compose | implemented (`docker-compose.sim.yml`, `services/sim_base`) |
| W2 | S4 Control GUI: grouped categories (11 groups) + Scenarios/Seeds/Logs/QuickLaunch tab windows | implemented (`gui_tabs/`) |
| W3 | S5 Cinema Control — Live Operations (tiles, hardware controls, KDM, HVAC, emergency, handover) | implemented (`cinema_control_lib.php`, `cinema_hw_bridge.php`, `cinema_control_api.php`, `_tab_operations.php`) |
| W3 | S6 Cinema Control — Sim Deck (matrix, chaos, load, overrides) | implemented (`_tab_simdeck.php`, `cinema_control.js`) |
| W4 | S7 `seed_massive.php` (customers 5000–8000, staff 800, catalog 18 franchises, concessions) | implemented (`dev_and_test/tes_seed/seed_massive/`) |
| W4 | S8 Simulator base image + body (`/health`, `/state`, `/event`, `/reset`) | implemented (`services/sim_base/Dockerfile` + `server.py`) |
| W5 | S9 Remaining simulators + `simctl.sh fleet` groups + stack_registry (33 sims) | implemented |
| W5 | S10 Nextcloud provisioning (extended + bulk) + calendars + Deck + ERP sync | implemented (`nc-provision-*.sh`, `nc_calendar_sync.php`, `nc_deck_sync.php`, `erp_client.php`, `erp_sync.php`, `erp-provision.sh`) |
| W6 | S11 GUI Scenarios/Seeds/Logs/QuickLaunch + presets | implemented (`gui_tabs/*`) |
| W6 | S12 Full regression sweep + docs | implemented (static gates run; live DB/Docker gates = Dev-host operator steps) |

Touched (W1): `app/sql/cinehausdb.sql` (Rev. 71 `RolleRecht` block),
`app/includes/auth.php`, `app/index.php`, `app/includes/admin_nav.php`,
`app/includes/header.php`, `app/includes/footer.php`, new
`app/pages|controllers|views/cinema_control.php`,
`app/assets/css/cinema_control.css`, `dev_and_test/tests/test_rev71_rbac_static.py`.

**W1 verification (2026-12-22):** `py_compile` OK · `test_rev71_rbac_static.py`
**12 tests OK** · `php_lint_fallback.py app` → **341 files, 0 findings** ·
`code_audit.py` → **clean (baseline-tolerated)**. No `php` CLI on the host — the
structural fallback linter covered the PHP gate. Live HTTP/DB smoke remains a
Dev-host operator step (`?seite=cinema_control` → 200 mgmt / 403 staff).

**W2–W6 verification (2026-12-24, S3–S12):**
- `py_compile` OK on `gui_tabs/*`, `stack_executor.py`, `sim_base/server.py`
- `bash -n simctl.sh`, `nc-provision-extended.sh`, `nc-provision-bulk.sh`, `erp-provision.sh` → OK
- `yaml.safe_load` OK on `docker-compose.yml` (adds mqtt/dozzle/dolibarr/invoice-ninja)
  and `docker-compose.sim.yml` (33 simulators, loopback 127.0.0.1:9000–9032)
- `php_lint_fallback.py app` → **352 files, 0 findings**
- `code_audit.py` → only pre-existing long-line findings remain (0 new from the wave;
  Dozzle socket mount documented as operator enable-step — audit gate forbids socket paths)
- unittest: `test_rev71_seed_static` 9 OK · `test_rev71_gui_static` 10 OK ·
  `test_rev71_rbac_static` 12 OK (31 Rev 71 tests green)
- New schema block: `KDM`, `SaalSensor`, `BetriebsUebergabe` (guarded `IF NOT EXISTS`)
- `UNVERIFIED:` live Dev-host gates (php CLI absent): `mariadb < app/sql/cinehausdb.sql`,
  `php dev_and_test/tes_seed/seed_massive.php --target=5000`, `docker compose --profile sim up -d`,
  HTTP smoke `?seite=cinema_control` (mgmt 200 / staff 403), `?api=state` JSON.

**Merged conflict resolution (2026-12-24):** the interrupted `git revert e9d087d`
left conflict markers in 5 files (`app/sql/cinehausdb.sql`,
`app/views/member/profile.php`, `app/views/admin_pos.php`, `app/views/account.php`,
`docs/project/topics/OPEN_TOPICS_STATUS.md`). Resolved by keeping the HEAD
(newer Rev. 80/82) content; the stale "parent of e9d087d" blocks were removed.

## Rev. 85 - CineHaus IAM / i18n / Integration Hub (PLAN complete + APPROVED, ACT running)
- Wave folder: [Rev85_CineHaus_IAM_i18n_Integration/](Rev85_CineHaus_IAM_i18n_Integration/00_EXECUTION_PLAN.md)
- Scope: two-tier LDAP (6 depts/60 roles, 253 accounts), zero local staff credentials, full DE/EN i18n, multi-instance hub, fan-shop, document templates, hall tech, IMDb dataset.
