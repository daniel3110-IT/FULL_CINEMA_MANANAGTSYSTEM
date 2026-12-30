# Slice 04 — Dev/Test Credentials Separation & Control GUI 3-Group Layout (Rev. 60C)

> **Workstream W4** · PLAN: `qwen/qwen3.6-plus` → ACT: `deepseek/deepseek-v4.1-flash-1214`
> Spec: [`../../01_Vision_and_Concept/05_topic_intake_queue.md`](../../01_Vision_and_Concept/05_topic_intake_queue.md) §5.4 · Tasks: [`../../01_Vision_and_Concept/06_active_tasks_and_checklist.md`](../../01_Vision_and_Concept/06_active_tasks_and_checklist.md) **T4.1–T4.5**
> Active roles: Security & Hardening Auditor (secret hygiene, production boundary),
> SRE / DevOps (zero-error startup, rollback-safe scripts), System & Scripting Specialist (GUI),
> Technical Writer (guides sync).

## 1. Scope & non-goals

**In scope**
- Split the root `test_credentials.md` into a dedicated, cleanly structured subfolder
  `dev_and_test/credentials/` — modular Markdown files **plus** a machine-readable
  `credentials.json` for scripts/containers (single source for imports).
- Root `test_credentials.md` becomes a short pointer (mapping table old § → new file).
- Append existing test fixtures cleanly into the new folder (documented append rule).
- 3-group container layout in `dev_and_test/tools_dev/cinehaus_control_gui.py`.
- POS payment simulator controls in the GUI (writes `dev_and_test/simulations/pos_terminal_state.json`,
  consumed by slice 02 `includes/pos_payment.php`).
- Update all documentation guides that reference the old path (grep-driven) + zero-error Dev/Test startup checks.

**Out of scope:** real secrets — **none** of these files may ever contain machine secrets; real
values stay in the gitignored `.env`. Production never ships or imports `dev_and_test/`.

## 2. Current-state inventory (verified)

| Area | File | Verified state |
|---|---|---|
| Credentials monolith | `test_credentials.md` (repo root) | §0 auth standard + LDAP; §0.3 app admin; §0.4 employee accounts; §7.1–7.6 infra accounts, LDAP users, groups/roles, URLs/ports (8081/8080/8082/8085/8181–8184/8090), RBAC matrix (`kasse` → `admin_reservations` 200 · `admin_snacks` 403) |
| Dev/test tree | `dev_and_test/` | `docker_containers/` (compose stack, `.env.example`, `bin/preflight.sh`, `bin/ldap-render.sh`), `tests/` (`smoke.sh`, `api_smoke.php`, `e2e_*`, `rbac_matrix.csv`, `quality_gate.sh`), `simulations/`, `tools_dev/` (`cinehaus_control_gui.py`, `stack_model.py`, `stack_registry.json`, `stack_executor.py`, `code_audit.py`, `php_lint_fallback.py`, `seed_infra.sh`), `bin/demo.sh` |
| Control GUI | `dev_and_test/tools_dev/cinehaus_control_gui.py` | Tk + customtkinter; sidebar + header + per-container ON/OFF switches (registry: `stack_registry.json` → `stack_model.py`); console tail; `--self-check` headless; worker results via callback queue (100 ms tick); no root |
| GUI doc references | `docs/README.md` L149, `test_credentials.md` refs | canonical dev/test pointers already listed |
| POS simulator state | — | does not exist yet (created by slice 02 T2.8) |

## 3. Target structure — `dev_and_test/credentials/`

```text
dev_and_test/credentials/
├── 00_README.md              # index, import contract, append rule, production boundary
├── 01_ldap_accounts.md       # LDAP server, bind DNs, bootstrap users, groups (from old §0/§7.1–7.3)
├── 02_app_accounts.md        # web app logins: admin, staff, demo RBAC accounts (old §0.3/0.4/7.6)
├── 03_rbac_matrix.md         # role→permission expectations incl. new pos.use (old §7.6 + Rev. 60)
├── 04_seed_data.md           # film/show/booking seed fixtures + seed commands
├── 05_pos_simulation.md      # POS test scenarios: Bar/Karte outcomes, terminal state file
├── credentials.json          # machine-readable source for scripts/containers
└── env_test.example          # test environment template (documented defaults, no real secrets)
```

### 3.1 Import contract (T4.1)

`credentials.json` schema (fictional test values only):

```json
{
  "schema_version": 1,
  "environment": "dev-test",
  "ldap": { "base_dn": "dc=cinehaus,dc=local", "bind_dn": "cn=admin,dc=cinehaus,dc=local",
            "password": "LDAP#Admin2026x", "users": [ { "uid": "l.bergmann", "mail": "lbergmann@cinehaus.local",
            "password": "Personal#26", "groups": ["box_office"] } ] },
  "app": { "admin": { "login": "admin@cinehaus.local", "password": "Admin#2026!" },
           "rbac_accounts": [ { "login": "kasse", "password": "Personal#26", "roles": ["box_office"] } ] },
  "pos_simulation": { "state_file": "dev_and_test/simulations/pos_terminal_state.json",
                      "outcomes": ["ok", "reject", "timeout"] }
}
```

- Every script/container that needs test credentials reads **only** `credentials.json`
  (documented in `00_README.md`); Markdown files are for humans.
- **Append rule:** new fixtures are added as new files `06_<topic>.md` + a new top-level JSON key +
  rows appended to `00_README.md`'s index — never by editing the import contract silently.

### 3.2 Root pointer + guide sync (T4.2)

- Root `test_credentials.md` shrinks to a pointer: purpose, security statement, mapping table
  (old § → new file), link to `dev_and_test/credentials/00_README.md`.
- Grep for `test_credentials` across `docs/`, `AGENT.md`, `dev_and_test/README.md`, `README.md`
  and update paths/links. Known hits: `docs/README.md` (L146, L177), `docs/guides/03_guides/GUIDE_Test_Environment.md`,
  `docs/guides/03_guides/LDAP_AUTH.md`. Do **not** forget `dev_and_test/tests/rbac_matrix.csv` comments if any.
- Production boundary: state in `00_README.md` and `docs/guides/03_guides/GUIDE_Production.md` that production
  images/mounts include `app/` only; `dev_and_test/` is excluded from handover packages.

## 4. Control GUI — 3-group layout + POS simulator (T4.3, T4.4)

### 4.1 Three container groups

Group the existing per-container switches (source of truth stays `stack_registry.json` /
`stack_model.py` — add an optional `group` field per service there; GUI reads it):

| Group | Services (registry keys as present in the stack) | Purpose |
|---|---|---|
| **1 · Core** | web (Apache/PHP app), db (MariaDB) | the cinema app itself |
| **2 · Identity & Groupware** | ldap, phpLDAPadmin/lam, nextcloud | login, groups, groupware |
| **3 · Tools & Simulation** | phpMyAdmin, payment simulators (8181–8183), mail simulator (8184), Stalwart | dev tooling and simulators |

GUI changes (keep the existing threading model — callback queue, single-flight poller, non-blocking
action lock; **no new dependencies**): render three collapsible group headers in the sidebar/container
area; unknown registry services fall into group 3; the running counter spans all groups.

### 4.2 POS payment simulator controls

New panel **"POS-Simulation"** (Group 3 area):

- Radio buttons / segmented switch: **Karte → ok · reject · timeout** and a **Bar** test toggle
  (always ok — Bar needs no terminal).
- Writes `dev_and_test/simulations/pos_terminal_state.json` atomically
  (`{"karte":"ok","updated":"<ISO>"}`; temp file + `os.replace`).
- Reads the current file on start (default `ok`) and shows the active state.
- Headless support: `cinehaus_control_gui.py --set-pos-karte ok|reject|timeout` exits 0/non-zero —
  used by e2e tests (slice 02 T2.8 consumes the same file).
- Optional button `Zustand zurücksetzen` → writes `ok`.

### 4.3 GUI hygiene rules

- Default is **never** destructive; all file writes stay under `dev_and_test/simulations/`.
- No secrets in the GUI, no network calls — pure local file toggling for the POS sim.
- `--self-check` must include the new panel construction and the JSON read/write round-trip.

## 5. Zero-error Dev/Test startup (T4.5)

- Run `bash dev_and_test/docker_containers/bin/preflight.sh` → no errors.
- `python3 dev_and_test/tools_dev/cinehaus_control_gui.py --self-check` → exit 0.
- `bash dev_and_test/tests/quality_gate.sh` → green.
- `sudo mariadb -u root < app/sql/cinehausdb.sql` → idempotent re-import without errors
  (covers slice 02/03 tables).
- Seeding: `php dev_and_test/tes_seed/seed_all.php` (or documented equivalent) must not reference the old
  `test_credentials.md` path; verify with grep.

## 6. File change map

| Task | Files |
|---|---|
| T4.1 | new `dev_and_test/credentials/` (8 files) |
| T4.2 | `test_credentials.md` (pointer), `docs/README.md`, `docs/guides/03_guides/GUIDE_Test_Environment.md`, `docs/guides/03_guides/LDAP_AUTH.md`, `docs/guides/03_guides/GUIDE_Production.md`, `AGENT.md`, `dev_and_test/README.md` |
| T4.3 | `dev_and_test/tools_dev/cinehaus_control_gui.py`, `dev_and_test/tools_dev/stack_registry.json`, `dev_and_test/tools_dev/stack_model.py` |
| T4.4 | `dev_and_test/tools_dev/cinehaus_control_gui.py`, `dev_and_test/simulations/pos_terminal_state.json` |
| T4.5 | startup verification only — no code unless a gate fails |

## 7. Acceptance criteria (slice exit)

- [ ] `dev_and_test/credentials/` exists with all 8 files; `credentials.json` is valid JSON containing the documented keys.
- [ ] Root `test_credentials.md` is a pointer; no credential table remains there; `grep -rn "test_credentials.md" docs/ AGENT.md README.md` shows updated links only.
- [ ] Control GUI shows exactly 3 groups; every registry service appears in a group; `--self-check` exit 0.
- [ ] POS simulation panel writes `pos_terminal_state.json` (atomic) and `--set-pos-karte reject` flips it; slice 02 Karte payment honours it.
- [ ] `bash dev_and_test/docker_containers/bin/preflight.sh`, `--self-check`, schema re-import and `quality_gate.sh` all pass with zero errors.
- [ ] No real secret exists anywhere in the new credential folder (fictional test values only).

## 8. Verification commands

```bash
python3 -c "import json;json.load(open('dev_and_test/credentials/credentials.json'));print('json ok')"
python3 dev_and_test/tools_dev/cinehaus_control_gui.py --self-check
python3 dev_and_test/tools_dev/cinehaus_control_gui.py --set-pos-karte reject && cat dev_and_test/simulations/pos_terminal_state.json
bash dev_and_test/docker_containers/bin/preflight.sh
sudo mariadb -u root < app/sql/cinehausdb.sql
bash dev_and_test/tests/quality_gate.sh
grep -rn "test_credentials.md" docs/ AGENT.md README.md | head -20
```

## 9. Risks & notes

- **Secret hygiene:** the credential files are committed by design (fictional data, see file header);
  machine secrets stay in `.env` only (Security & Hardening Auditor gate).
- **Registry compatibility:** adding `group` must not break `stack_model.py` consumers — default the
  field when absent.
- **Rollback safety:** JSON write is atomic (`tempfile` + `os.replace`); GUI never blocks the Tk main loop.
