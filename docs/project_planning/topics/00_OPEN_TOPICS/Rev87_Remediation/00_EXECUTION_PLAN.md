# Rev. 87 — Stack · Auth · Routing · ContainerControl Remediation (Execution Plan)

Status: **implemented (Dev/Test)** · Date: 2026-12-24 · Scope: Dev/Test only (AGENTS.md §2e)

This wave remediates the findings of the 2026-12-24 Deepdrift session and the
open topics around the local Docker stack, the Authentik IdP, the LDAP-only
staff model, the unified login form, the split-stack port map and the native
Rust ContainerControl GUI.

## 1. Topic index

| # | File | Topic |
|---|---|---|
| 01 | [`01_env_and_compose_fixes.md`](01_env_and_compose_fixes.md) | `.env` sync + `KINO_DB_ROOT_PASS` compose interpolation fix + bulk/group action wiring |
| 02 | [`02_authentik_startup_fix.md`](02_authentik_startup_fix.md) | `authentik-server` / `authentik-worker` startup failure (blank secrets) |
| 03 | [`03_ldap_only_staff_model.md`](03_ldap_only_staff_model.md) | LDAP-only staff & group management model (no local DB staff seeds) |
| 04 | [`04_unified_login_flow.md`](04_unified_login_flow.md) | Single credential form, SSO button removed, auto-detection backend |
| 05 | [`05_split_stack_port_map.md`](05_split_stack_port_map.md) | Split-stack routing :8081 / :8098 / :8099 / :8100 + 404 fix |
| 06 | [`06_rust_containercontrol_gui.md`](06_rust_containercontrol_gui.md) | Native Rust GUI: UI scaling, registry cleanup, Python GUI removal |
| 07 | [`07_apache_php_removal.md`](07_apache_php_removal.md) | Removal of both legacy Apache+PHP web entries from ContainerControl |
| 08 | [`08_directory_rename_docker_containers.md`](08_directory_rename_docker_containers.md) | Directory rename `docker_containers` ← `docker_dev` (repo-wide sweep) + host recreate step + `bin/stack.sh` manager |
| 09 | [`09_dynamic_paths_and_legacy_python_removal.md`](09_dynamic_paths_and_legacy_python_removal.md) | Dynamic-path rules sweep (`/home/` cleanup) + `legacy_python/` deletion + test/doc re-pointing |

## 2. Resolved findings (from the 2026-12-24 audit)

| Finding | Resolution | File(s) |
|---|---|---|
| Compose `rc=1`: `KINO_DB_ROOT_PASS` missing | Root `.env` + `.env.example` now carry `KINO_DB_ROOT_USER` / `KINO_DB_ROOT_PASS` dev defaults | `01` |
| Authentik server/worker `exited` (blank `AUTHENTIK_SECRET_KEY`, `AUTHENTIK_POSTGRES_PASS`) | Non-empty secrets in `dev_and_test/docker_containers/.env` + compose `:-` fallbacks on server/worker/db | `02` |
| Frontend SSO button on the login page | Button + GET SSO redirect + `sso_dev_auto_login()` removed; single form only | `04` |
| Legacy local staff seeds (`kasse`, `einlass`, `service`, `buchhaltung`, `lbergmann`, `trauber`, `esommer`, `dkrause`, `admin@cinehaus.local`) | Removed from `seed_personal.php`, `seed_bulk.php`, `02_app_accounts.md`; cleanup ranges still purge old rows | `03` |
| 404 on `localhost:8098` / `:8099` / `:8100` | Bare `/` resolves to `modus_start_route()` per app mode; post-login fallback uses the same helper | `05` |
| Legacy `CINEHAUS Web (Apache+PHP)` + `Quick-Dev Web` + Quick-Dev DB entries | Removed from `container_registry.json` (63 → 59 services), compose_sync ignores `web` + quickdev | `06`, `07` |
| Small/cramped ContainerControl UI | `theme::apply_ui_scale()` (body 16.5, buttons 16, mono 15.5, interact 40×30), larger rows/dots/paddings/window | `06` |
| Python GUI (`cinema_containercontrol_gui.py`) performance bottleneck | Entry replaced by a deprecation forwarder to the Rust binary; shim auto-builds the Rust release binary | `06` |

## 3. Source note

The Deepdrift path named in the task (`docs/reference/deepdrift_reports/Report_24.12.2026`)
does not exist in this checkout — probed `Report_24.12.2026/`,
`Report_24122026/`, `Report_24.12.2026.md` and the flat 2026-12-24 file set
listed in `docs/reference/deepdrift_reports/README.md`. The remediation baseline was
reconstructed from the task description, the provided screenshots and a code
audit (including the Rev. 85 DIT group-search bug found while auditing login).
Remaining Deepdrift items stay open until the report file is available.

## 4. Acceptance commands

```bash
# PHP syntax + gates
php -l app/index.php && php -l app/controllers/login.php && php -l app/views/login.php
php -l app/includes/app_mode.php && php -l dev_and_test/tes_seed/seed_personal.php && php -l dev_and_test/tes_seed/seed_bulk.php
bash dev_and_test/tests/quality_gate.sh

# Rust gates
cd dev_and_test/cinema_containercontrol && cargo check && cargo clippy && cargo test
cargo run --release -- --self-check

# Stack / env verification
cd dev_and_test/docker_containers && docker compose config -q            # 0 = interpolation clean
docker compose --profile sso up -d authentik-db authentik-redis authentik-server authentik-worker
docker compose ps                                                 # server/worker healthy
curl -fsS http://localhost:9000/-/health/live/

# Routing verification
curl -I http://localhost:8081/            # 200 public web
curl -I http://localhost:8098/            # 200 admin suite (admin_panel)
curl -I http://localhost:8099/            # 200 POS kiosk (admin_pos)
curl -I http://localhost:8100/            # 200 CinemaControl shell
```
