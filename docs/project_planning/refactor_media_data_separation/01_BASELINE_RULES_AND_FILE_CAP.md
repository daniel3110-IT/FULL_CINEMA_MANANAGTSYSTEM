# Part A — Global Baseline Rules & File-Size Cap

> Wave: `refactor_media_data_separation` · Slice S1 (docs) + P2/P3 (pending splits)

## 1. Rules codified (binding for both repositories)

| # | Rule | Source |
|---|---|---|
| 1 | Every file < 350 lines (code, scripts, configs, docs) | `AGENTS.md` §2d |
| 2 | Documentation modularity: > 2 `.md` files per documentation domain, `docs/` root holds ≤ 2 `.md` | `AGENTS.md` §2i |
| 3 | Zero hardcoded absolute paths (`/home/...`); relative paths from project root + env vars | client order |
| 4 | Template baseline `00_AI_PROJECT_TEMPLATES` carries the same rules | client order |

## 2. Measured over-cap files at wave start (2026-12-29)

Excluded from the sweep: `.venv/`, `__pycache__/`, `docs/.../archive/` historical
snapshots, data files (`.json` manifests, `container_registry.json`).

### 2.1 CRITICAL (≥ 1000 lines)

| File | Lines | Target slice |
|---|---|---|
| `app/sql/cinehausdb.sql` | 4053 | S2 — schema split (done as additive `database/schema/`) |
| `database/seeds/dev_test/sql/02_seed_bulk.sql` | 1384 | P3 — split into banded parts |
| `dev_and_test/docker_containers/docker-compose.yml` | 1041 | P3 — profile-fragment split |

### 2.2 HIGH (500–999 lines)

| File | Lines |
|---|---|
| `app/views/admin_system.php` | 853 |
| `app/includes/auth.php` | 842 |
| `dev_and_test/tes_seed/seed_synthetic.php` | 782 |
| `dev_and_test/e2e/test_all_services_auth.py` | 780 |
| `app/api/index.php` | 683 |
| `dev_and_test/tests/test_rev83_static.py` | 654 |
| `app/index.php` | 654 |
| `app/includes/ldap_client.php` | 633 |
| `app/views/admin_ai.php` | 570 |
| `app/controllers/admin_films.php` | 524 |

### 2.3 MEDIUM (350–499 lines)

`app/includes/header.php` 491 · `app/tools/fetch_posters.php` 478 ·
`app/controllers/seats.php` 465 · `app/includes/gallery_rooms.php` 463 ·
`dev_and_test/tes_seed/seed_test_data.php` 461 · `app/includes/ai.php` 456 ·
`app/tools/generate_sql_seeds.py` 453 · `app/controllers/admin_system.php` 435 ·
`app/includes/image_bridge.php` 431 · `app/controllers/admin_accounting.php` 409 ·
`dev_and_test/tools_dev/stack_executor.py` 401 · `dev_and_test/tes_seed/seed_bulk.php` 388 ·
`app/controllers/GalerieController.php` 386 ·
`dev_and_test/docker_containers/bin/nc-provision.sh` 381 ·
`app/includes/mail.php` 375 · `dev_and_test/tools_dev/seed_nextcloud_demo.py` 373 ·
`dev_and_test/tools_dev/php_lint_fallback.py` 366 ·
`app/controllers/admin_schedule.php` 365 · `dev_and_test/tools_dev/secure_erase.sh` 361 ·
`app/views/admin_nextcloud.php` 352 · `app/includes/gastro_catalog.php` 352

## 3. Split pattern (for pending slices P2/P3)

Splitting rules applied to every over-cap file:

1. **One responsibility per file.** Routes/enums → `app/routes/`; domain helpers →
   `app/includes/<domain>/`; admin views → `app/views/admin_system/` partials.
2. **No behaviour change** in a split commit — move code verbatim, add `require_once`
   (PHP) or imports (Python).
3. **Verify:** `php -l` / `python3 -m py_compile` on every new file + `wc -l` ≤ 350.
4. **Swipe order:** biggest first; one file per slice; never two splits in one commit.
5. **Static tests:** test files asserting path literals (`media/movies/poster/`,
   `Seite` enum values) must stay green after each split.

## 4. Zero hardcoded paths — gateway

Gateway command (must return 0 hits in code/config):

```bash
grep -rn "/home/" app/ dev_and_test/ database/ docker/ scripts/ \
  --include='*.php' --include='*.py' --include='*.sh' --include='*.yml' \
  --include='*.json' | grep -v "homeDirectory"
```

State after this wave:
- 4 files under `docs/toolbox/pipelines/` cleaned in slice S8.
- LDAP `homeDirectory: /home/<uid>` (directory attribute, not a filesystem path) stays
  — it is POSIX schema data for the demo LDAP tree (`dev_and_test/tes_seed/seed_ldap_users.py`,
  generated `ldap_staff.ldif`) and resolved inside the LDAP container, not the host.
- New env contract `CINEMA_DEMO_DATA_ROOT` added in slice S9 (`.env.example`).

## 5. Documentation modularity state

`docs/` root holds exactly `README.md` + `PROJECT_CHARTER.md` (≤ 2 rule holds).
This wave adds `docs/project_planning/refactor_media_data_separation/` (8 files) so the
wave documentation is split by domain instead of one monolith.
