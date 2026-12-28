# 09 · Dynamic Paths, Legacy-Python Removal & Rules Audit (Rev. 87)

Status: **done** (Rev. 87) · Date: 2026-12-24 · Scope: repo-wide (code, config, docs)

## Applied rules

1. **Dynamic project root discovery** — no machine-specific base paths; only the
   root folder names are constant (`FULL_CINEMA_MANANAGTSYSTEM`,
   `AI_PROJECT_TEMPLATES`). Shells discover the root via `pwd`,
   `git rev-parse --show-toplevel` or a folder-name search.
2. **Zero hardcoded absolute paths** — relative paths, `CARGO_MANIFEST_DIR`,
   `Path(__file__).resolve()`, `$PROJECT_ROOT` or placeholders only.
3. **Docker lifecycle** — see `docs/architecture/guidelines/DOCKER_STACK_LIFECYCLE.md`
   (compose-only; `docker compose ps` read-only).
4. **`legacy_python` removal** — the Python/CustomTkinter archive was deleted
   after the safety check; the Rust GUI is the only implementation.

## 1. Hardcoded absolute paths — cleanup results

| Item | Result |
|---|---|
| Initial `/home/` grep | 33 `.md` + 4 code/config files (+ 2 stale dry-run logs) |
| `.md` sweep (32 files) | prefixes replaced: `/home/.../FULL_CINEMA_MANANAGTSYSTEM` → `$PROJECT_ROOT`; `/…/AI_CINEHAUS_Cinemasystem` → `$PROJECT_ROOT`; `/…/01ProgrammierungDaten` → `$WORKSPACE`; `/home/daniel` → `$HOME` |
| `docker/local-apache/cinehaus.local.conf` | absolute vhost paths → `__PROJECT_ROOT__` placeholder + replace instructions in the header comment |
| `dev_and_test/tools_dev/_gen_docs.py` | hardcoded `BASE` → `pathlib.Path(__file__).resolve().parents[2]` (dynamic repo root) |
| stale logs | `dev_and_test/tools_dev/logs/secure_erase_*.log` removed |
| remaining `/home/` hits | 1 false positive (`footer/home/bar` route text in an archive doc) |

## 2. `legacy_python` — safety check & deletion

- **Safety check**: all references audited (code, scripts, Dockerfiles, CI,
  Rust, tests); all features exist in the Rust GUI (`src/*.rs` + `src/ui/*.rs`,
  36 cargo tests passing).
- **Deleted**: `dev_and_test/cinema_containercontrol/legacy_python/`
  (26 files, ~584 KB) and the obsolete Python unit tests
  `dev_and_test/tests/test_cc_{paths,config_remote,registry,state}.py`.
- **Re-pointed to Rust**:
  - `test_rev71_gui_static.py` → checks `src/app.rs` dialogs (`scenarios_open`,
    `seeds_open`, `quicklaunch_open`) + `src/ui/terminal.rs` (`draw_logs_tab`).
  - `test_rev83_static.py` → palette from `src/theme.rs` (0x hex constants);
    core-api compose wiring from merged `docker-compose.yml`; verify-script
    needle updated.
  - `verify_rev83.sh` → `docker-compose.yml` yaml check + single compose config
    (apps merged; `docker-compose.apps.yml` deleted earlier).
  - `quality_gate.sh` py_compile scope · `code_audit.py` `PY_GLOBS` cleaned.
- **Docs updated** (all say "removed/deleted in Rev. 87"): `AGENT.md`,
  `dev_and_test/README.md`, `cinema_containercontrol/README.md`,
  `ADR-Rev86-01`, `STALWART_MAIL_DOCKER.md`,
  `SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md`, DevOps `01_infrastructure…`,
  `project/topics/README.md`, Rev86 wave docs (suffix note),
  Rev87 topic 06, `cinehaus-internal-api-v1.yaml` description.
- **Verification**: no `legacy_python` references remain in code/tests;
  remaining doc mentions are explicitly marked as deleted.

## 3. Verification (all executed)

| Gate | Result |
|---|---|
| `python3 -m py_compile` touched files | OK |
| `test_rev71_gui_static.py` | 10/10 OK |
| `test_rev83_static.py` | 56/56 OK |
| `code_audit.py` | clean |
| `cargo check` / `cargo test` (36/36) / `cargo build --release` | OK (binary rebuilt) |
| grep `/home/` repo-wide | 1 false positive only |
| grep `legacy_python` in code/tests | 0 hits |
