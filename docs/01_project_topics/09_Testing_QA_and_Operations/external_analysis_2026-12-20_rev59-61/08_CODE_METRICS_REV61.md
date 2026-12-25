# Code Metrics — Rev. 59–61 (change-derived)

> **NOT MEASURED** — the host shell hung in every session, so `find`/`wc` metrics could not
> be collected. The numbers below are **derived from the change log** (files created or
> modified by the AI sessions) and are lower-bound estimates, not repository totals.
> Run the measurement commands in §3 on a working shell to get real figures.

## 1. Change inventory (from the session change log)

| Category | New files (≈) | Notes |
|---|---:|---|
| PHP app (`app/**`) | 15 | POS includes (3), POS payment client (1), MVC trios: `admin_pos_bon` (3), `admin_pos_config` (3), `admin_external_links` (3), `admin_saas_links` (3) — wait: bonus/config/external/saas = 12 + pos_client 1 + pos includes 3 = 16 · plus `app/.htaccess`, `app/assets/css/pos.css` → **18** incl. config/css |
| Python service (`services/pos_payment_simulator/`) | 3 | `server.py` (~246 lines), `Dockerfile`, `requirements.txt` |
| Dev/Test assets (`dev_and_test/**`) | 12 | `credentials/` 8 files, `pos_terminal_state.json`, `tests/test_pos_payment_simulator.py`, `tests/verify_rev59_61.sh` |
| Docs (`docs/**`) | 16 | blueprints 6 + 02b, this external-analysis package 9 |
| GUI/tooling (`dev_and_test/tools_dev`) | (modified) | `cinehaus_control_gui.py`, `stack_registry.json`, `stack_model.py` |

| Category | Modified files (≈) | Highlights |
|---|---:|---|
| Router/RBAC | 2 | `app/index.php`, `app/includes/auth.php` |
| Nav/shell | 3 | `admin_panel_shell.php`, `management_nav.php`, `admin_nav.php` |
| Management/stats/receipts/employees/AI | 10 | controllers/views |
| Booking/speed | 3 | `controllers/seats.php`, `includes/footer.php`, `app/.htaccess` (new) |
| Layout/CSS | 4 | `header.php`, `footer.php` (POS shell), `cinehaus.css`, `tokens.css` |
| POS payment wiring | 3 | `pos_booking.php`, `admin_pos_config` controller/view |
| Env/config | 4 | root `.env.example`, docker_containers `.env.example`, `integrations.example.json`, `test_credentials.md` |
| Seeder/schema | 1 | `app/sql/cinehausdb.sql` (+ 4 tables, + 2 permission seed blocks) |
| Docs/guides/roadmap | 8 | `PROJEKT_ROADMAP.md`, root `README.md`, `dev_and_test/README.md`, `simulations/README.md`, 3 guides, `docs/README.md` |

**Net new SQL objects:** 4 tables (`KassenSession`, `KassenTransaktion`, `KassenZahlung`,
`ExternerLink`), 2 guarded permission seed blocks (`pos.use` role 3, `links.use` all roles).

**Net new routes:** 5 (`admin_pos` rewritten history + `admin_pos_bon`, `admin_pos_config`,
`admin_external_links`, `admin_saas_links`).

## 2. Estimated code volume of the AI-authored additions

| Artifact | Est. lines |
|---|---:|
| `services/pos_payment_simulator/server.py` | ≈ 246 (exact — file read-back) |
| `app/includes/pos_payment_client.php` | ≈ 165 |
| `app/includes/pos_booking.php` | ≈ 171 |
| `app/includes/pos_payment.php` | 84 |
| `app/includes/pos_session.php` | ≈ 70 |
| `app/controllers/admin_pos.php` | ≈ 245 |
| `app/views/admin_pos.php` | ≈ 222 |
| `dev_and_test/tests/test_pos_payment_simulator.py` | ≈ 125 |
| other new PHP trios + CSS + SQL | ≈ 700–900 |
| new docs (blueprints + package) | ≈ 1600–1900 |

(Line counts are from read-back excerpts; treat as approximate.)

## 3. Measurement commands (run on working shell)

```bash
# PHP tree size
find kino -name '*.php' | wc -l
find kino -name '*.php' -print0 | xargs -0 wc -l | tail -1
# New POS/links files
ls -la app/includes/pos_*.php app/includes/external_links.php
# Service
wc -l services/pos_payment_simulator/server.py
# Docs
find docs -name '*.md' | wc -l
find docs/01_project_topics -name '*.md' | wc -l
# Tests
find dev_and_test/tests -name 'test_*.py' | wc -l
# Full repo
find . -path ./.git -prune -o -type f -print | wc -l
```

## 4. Metric provenance

- Exact values available from read-back: `server.py` 246 lines (final read), `pos_payment.php` 84 lines.
- All other numbers: change-log derived estimates → verify with §3 commands.
- Baseline reference from docs: docs/README.md Rev. 45 counts (643 files / 86 295 lines) — pre-Rev. 59, stale.
