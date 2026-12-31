# toolbox/ — Dev/Test Toolbox: Environment Template · Generators · Pipelines · Scripts

> **What this folder is:** the Dev/Test toolbox of FULL_CINEMA_MANANAGTSYSTEM — the
> ENV_SETUP environment template plus free generator tool docs (`generators/`),
> asset pipeline docs (`pipelines/`), simulation recipes and script templates (`scripts/`).
> **Renamed from `docs/environments/` (2026-12-28)** — the content outgrew the name.
>
> **Environment template part:** one project = one environment document. Different projects need
> different software stacks, runtimes and configurations — this folder holds the *template*
> they are written from; the filled document lives in the project repo (`docs/ENV_SETUP.md`).
>
> **What this folder is NOT:** the host inventory. Host OS, hardware, drivers, runtimes,
> ports and paths are documented once in `SYSTEM_INVENTORY.md` (host inventory, external)
> and are **referenced, never copied**. Machine-readable binding of one project:
> [`../../PROJECT_PROFILE.yaml`](../../PROJECT_PROFILE.yaml).
>
> **English only · Dev/Test only — Production is AI-free** (`AGENTS.md` §2e).

## 1. Files

| File | Purpose |
|---|---|
| `ENV_SETUP_TEMPLATE.md` | Fill-in template — 7 blocks: project & environment metadata · OS & container runtime · core language & runtime versions · software stack & dependencies · environment variables & secrets management · setup, build & verification commands · hardware/resource constraints (+ instantiation checklist and change log) |
| `scripts/` | Template copies of the repo `scripts/` one-command helpers — see [`scripts/README.md`](scripts/README.md) |
| `README.md` | This file — instantiation, naming convention, relationship to the governance layer, guardrails |

## 2. Instantiate (per project)

```bash
# from the template clone, for a new or existing project
mkdir -p <project>/docs
cp toolbox/ENV_SETUP_TEMPLATE.md <project>/docs/ENV_SETUP.md
```

1. Replace **every** `«…»` placeholder; delete rows that do not apply. A placeholder that
   survives is an unverified fact (`AGENTS.md` §6 — never invent paths, ports or versions).
2. One file per environment type when Dev / Test / Staging differ (§4 naming).
3. Reference host facts, never duplicate them: `SYSTEM_INVENTORY.md` §2 (OS, hardware,
   GPU/driver notes), §3 (runtimes, tooling), §4 (ports, endpoints), §5 (security boundaries).
4. Keep the machine-readable switches in `PROJECT_PROFILE.yaml` (`tier`, `security_mode`,
   `capabilities`, `local_endpoints`, `constraints`) — the environment document explains
   *how* they are run; it does not redefine them.
5. Setup scripts referenced by §6 of the template follow the standard `setup/` layout:
   `blueprints/universal/universal-tool-and-setup-adapter.md`.

## 3. Relationship to the governance layer

| Concern | Single source of truth |
|---|---|
| Host OS, hardware, drivers, ports, paths, handover staging | `SYSTEM_INVENTORY.md` (host inventory, external) |
| Project capability binding (tier · `security_mode` · capabilities · endpoints · constraints) | [`../../PROJECT_PROFILE.yaml`](../../PROJECT_PROFILE.yaml) |
| Per-project environment document (the filled-in copy of this folder's template) | `<project>/docs/ENV_SETUP.md` |
| Setup / pre-flight / dry-run / rollback contract | `blueprints/universal/universal-tool-and-setup-adapter.md` |
| Disposable integration test environments (Tier 3+) | `blueprints/testing/integration-environments.md` |
| Release handover to AI-free production | `blueprints/infrastructure/prod-handover-protocol.md` |
| Cost ledger / resource ceilings | `finops/cost-tracking-template.md`, `finops/infrastructure-cost-control.md` |

## 4. Naming convention

| Environment type | File name | Notes |
|---|---|---|
| `Dev` | `docs/ENV_SETUP.md` | default — the developer workstation local to the project |
| `Test` | `docs/ENV_SETUP.test.md` | disposable / CI / containerized; synthetic data only |
| `Staging` | `docs/ENV_SETUP.staging.md` | Tier 4 parity only; still Dev/Test-governed, never production credentials |

State the environment type in §1 of the document — one value per file, never a mix.

## 5. Guardrails

- **English only** — `scripts/audit/verify_repo_integrity.py` (`[i18n]`) fails otherwise.
- **No secrets** — key *names* and `.env.example` structure only; real values come from the
  env or the encrypted store (`SYSTEM_INVENTORY.md` §5.3).
- **Pinned versions, verified by a recorded command** — never a guessed version
  (`SYSTEM_INVENTORY.md` §3.1).
- **Loopback by default** — every local service binds `127.0.0.1`
  (`SYSTEM_INVENTORY.md` §4.5); `0.0.0.0` needs human approval and a firewall rule.
- **Explicit resource limits** — every container/VM declares `cpus` + `memory`; the
  worst-case sum stays below the host budget (`finops/infrastructure-cost-control.md`).
- **Keep the filled document ≤ ~350 lines** (`AGENTS.md` §2d) — link to the inventory and
  blueprints instead of copying them.
- **Dev/Test only** — no production host, credential, endpoint or data ever appears here
  (`AGENTS.md` §2e).

---

## 6. Free generator tools & asset pipelines (added 2026-12-28)

This folder also hosts the documentation for every free generator tool and the
asset-generation pipelines:

| Topic | Entry point |
|---|---|
| All 15 free generator tools (index) | [`generators.md`](generators/README.md) |
| Realistic faces (ThisPersonDoesNotExist) | [`avatars-realistic.md`](generators/avatars-realistic.md) |
| Stylized characters & mascots (Perchance) | [`characters-stylized.md`](generators/characters-stylized.md) |
| Icons & favicons (Favicon.io · Flaticon · Noun Project) | [`icons-favicons.md`](generators/icons-favicons.md) |
| Web fonts (Font Squirrel) | [`typography-fonts.md`](generators/typography-fonts.md) |
| Stock photos (Unsplash DE) | [`photography-stock.md`](generators/photography-stock.md) |
| Fake identities & documents (Dev/Test) | [`fake-identities.md`](generators/fake-identities.md) |
| Nextcloud test-data simulation (recipe) | [`nextcloud-test-data.md`](generators/nextcloud-test-data.md) |
| Universal simulation — 1 core + N adapters (recipe) | [`universal-simulation.md`](generators/universal-simulation.md) |
| Universal all-in-one simulation — SQL/NoSQL · PDF+XML · `--serve` API | [`universal-all-in-one.md`](generators/universal-all-in-one.md) |
| Employment certificates (Dev/Test) | [`employment-certificates.md`](generators/employment-certificates.md) |
| Legal pages (Impressum generator) | [`legal-pages.md`](generators/legal-pages.md) |
| Placeholder text (Lorem Ipsum DE) | [`placeholder-text.md`](generators/placeholder-text.md) |
| Public API discovery (publicapis.dev) | [`public-apis.md`](generators/public-apis.md) |
| Asset pipelines overview (Rev. 99) | [`asset-pipeline-overview.md`](pipelines/README.md) |
| ComfyUI asset spec (full, Rev. 99) | [`comfyui-asset-spec.md`](pipelines/comfyui-asset-spec.md) |
| ComfyUI pipeline summary | [`comfyui-pipeline.md`](pipelines/comfyui-pipeline.md) |
| Fallback routes (PhotoCraft/VectorCraft/PDFCraft/Tier-1) | [`fallback-routes.md`](pipelines/fallback-routes.md) |
| ComfyUI recovery & fast settings | [`comfyui-recovery.md`](pipelines/comfyui-recovery.md) |
| Repo scripts (template copies — Dev/Test helpers · preflight · seeders · pipeline) | [`scripts/README.md`](scripts/README.md) |
| VectorCraft capability catalogue (vector/SVG assets) | [`vectorcraft/README.md`](vectorcraft/README.md) |
| SVG composition rules (viewBox · layers · icon grids · paths) | [`svg-composition-rules.md`](vectorcraft/svg-composition-rules.md) |
| PhotoCraft capability catalogue (photoreal/raster assets) | [`photocraft/README.md`](photocraft/README.md) |
| Prompt patterns · resolution ladder · WebP/AVIF compression | [`prompt-patterns.md`](photocraft/prompt-patterns.md) |
| Visual asset template index (marketing · business · branding) | [`visual_assets/README.md`](templates/visual_assets/README.md) |
| Marketing & print templates (posters · banners · ads · cinema promo) | [`marketing-print.md`](templates/visual_assets/marketing-print.md) |
| Business & operations templates (invoices · receipts · letterheads · wireframes) | [`business-docs.md`](templates/visual_assets/business-docs.md) |
| Content & branding templates (memes · thumbnails · stickers · character sheets) | [`content-branding.md`](templates/visual_assets/content-branding.md) |

Generated file storage: runtime assets live in `app/assets/` and `app/media/`
(the former docs asset folder was removed in Rev. 115 — runtime assets live in `app/media/`).

## 7. AI Media Generation Toolbox (Rev. 112 · expanded Rev. 116)

The universal Python CLI & package for AI-generated media assets lives in
[`ai_toolbox/`](ai_toolbox/README.md):

| Topic | Entry point |
|---|---|
| Quick start, CLI reference, performance notes | [`ai_toolbox/README.md`](ai_toolbox/README.md) |
| Step-by-step operator manual | [`ai_toolbox/GUIDE.md`](ai_toolbox/GUIDE.md) |
| GUI module map, layout, threading model | [`ai_toolbox/GUI_ARCHITECTURE.md`](ai_toolbox/GUI_ARCHITECTURE.md) |
| Revision history (Rev. 116 expansion) | [`ai_toolbox/CHANGELOG.md`](ai_toolbox/CHANGELOG.md) |
| Batch config JSON/YAML schema | [`ai_toolbox/BATCH_CONFIG_SCHEMA.md`](ai_toolbox/BATCH_CONFIG_SCHEMA.md) |
| Combined project config (requirements + presets + manifest) | [`ai_toolbox/config/configproject.confproject.json`](ai_toolbox/config/configproject.confproject.json) |
| All JSON configs (config.json, schema, templates, project config) | [`ai_toolbox/config/`](ai_toolbox/config/) |

Rev. 116 adds optional multi-modal reference inputs (up to 10 files per media
type), multi-model slots (1–10 models in parallel), parallel multi-media /
multi-format batch execution and an adaptive Simple/Parallel UI mode.

Key commands: `python3 -m docs.toolbox.ai_toolbox --help` · `config-ui` ·
`status` · `menu` · `generate` · `generate-batch` · `generate-parallel` ·
`generate-batch-config` · `optimize` · `import`.

### Phase II production run (2026-12-31) — 23 assets, ≤ $15 budget

- Budget caps set first: `budget.total 15.00` · daily/monthly openrouter 15.00.
- Models: `qwen/qwen-image-3-pro` (7 CineOwl mascots M1–M7 + 1 retry) ·
  `black-forest-labs/flux.2-pro` (16 ads: 8 themes × banner + poster).
- Output: `app/media/marketing/mascots/runtime/cino_*.png` (7) +
  `app/media/marketing/ads/runtime/*_{banner,poster}.png` (16) — 23 assets,
  41.8 MB; wired as 16 `marketing_ads` rows.
- Spend: **$0.096** est. (history.json, 24 records) — 0.6 % of the cap;
  ledger: `docs/reference/finops/ledger.md` · changelog: `ai_toolbox/CHANGELOG.md`
  Rev. 117.
