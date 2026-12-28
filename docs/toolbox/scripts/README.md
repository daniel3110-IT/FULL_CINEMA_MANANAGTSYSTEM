# scripts/ — One-Command Helpers & Pipeline Scripts (Template Copies)

> **What this is:** simple template copies of the repository root `scripts/` folder,
> kept here as reference templates for the Dev/Test environment documentation.
> **Source of truth:** the repo `scripts/` folder (runtime location). These copies
> are snapshots (2026-12-28) — edit the repo scripts, never these copies.
> **Encoding rule:** run the scripts from the repo root (`bash scripts/…`), not from this docs path.
> **Last updated:** 2026-12-28 · **Back to:** [`../README.md`](../README.md)

---

## 1. Dev/Test one-command helpers (bash)

| Script | Purpose | Usage |
|---|---|---|
| `test_setup.sh` | Start the quick Docker stack (`docker-compose.dev.yml`), wait for the DB, then clean install or full demo seed, verify HTTP 200 | `bash scripts/test_setup.sh [--clean \| --with-demo]` |
| `test_reset.sh` | Tear down the quick stack **including volumes** and re-create a fresh environment — **DESTRUCTIVE** | `bash scripts/test_reset.sh [--clean \| --with-demo]` |
| `seed_dev.sh` | Re-run the Dev/Test demo seed chain against the running stack (idempotent) | `bash scripts/seed_dev.sh [--synthetic]` |

## 2. Production preflight (human-operated, read-only)

| Script | Purpose | Usage |
|---|---|---|
| `prod_5container_preflight.sh` | Read-only preflight for the 5-container production stack (VM prerequisites + `.env.prod` checks); exit 0 = ready | `bash scripts/prod_5container_preflight.sh [env-file]` |

> Production is AI-free (AGENTS.md §2e) — this helper only checks, a human operator executes.

## 3. Dolibarr gastronomy seeders (php, Rev. 88)

| Script | Purpose | Usage |
|---|---|---|
| `seed_dolibarr_gastro.php` | Idempotent Dolibarr gastro seeder — 500 POS-ready products, 3 category trees | `php scripts/seed_dolibarr_gastro.php [--dry-run] [--clear-cache]` |
| `seed_dolibarr_gastro_data.php` | Data definitions for the gastro seeder | loaded by the seeder |

## 4. Asset pipeline scripts (python + json, Rev. 99)

| Script | Purpose |
|---|---|
| `generate_cinema_assets.py` | Memory-safe multi-tool asset generator/router (ComfyUI + flatpak routes) — `--dry-run`, `--only <id>` |
| `cinema_asset_workflows.py` | ComfyUI workflow graphs (checkpoint + Flux) |
| `assets_manifest.json` | Asset catalogue + prompts (machine-readable manifest) |

## 5. Related documentation

| Doc | Path |
|---|---|
| Asset pipelines overview | [`../pipelines/README.md`](../pipelines/README.md) |
| ComfyUI pipeline spec | [`../pipelines/comfyui-asset-spec.md`](../pipelines/comfyui-asset-spec.md) |
| Dev/Test setup guides | [`../../guides/setup/quick_start.md`](../../guides/setup/quick_start.md) · [`../../guides/setup/seed_dev_test.md`](../../guides/setup/seed_dev_test.md) |
| Production runbook | [`../../guides/operations/production_runbook.md`](../../guides/operations/production_runbook.md) |
| Nextcloud test-data simulation scripts | [`../generators/scripts/`](../generators/scripts) |
