# Repository Inventory — KI_CINEHAUS (Phase 0, measured 16.12.2026)

> Method: `find` + Python walk (`/tmp/ch_metrics.py`), excluding `.git/`, `__pycache__/`, `.ruff_cache/`.
> Raw file count incl. caches: **770** · clean count: **760 files / 76 840 text lines**
> Binary assets (counted as files, 0 lines): 86 (SVG 64, JPG 14, PNG 6, ICO 1, TTF 1).

## 1. Top-level directories

| Area | Files | Lines |
|---|---:|---:|
| `kino/` (app: pages, controllers, views, includes, cli, api, assets, sql, tools) | 345 | 32 551 |
| `docs/` (all documentation incl. template suites) | 319 | 32 797 |
| `docker/` (`docker/dev/` stack + `docker/local-apache/` + vhost) | 32 | 2 686 |
| `tools/` (Control Center GUI, proxy, stack model/executor, code_audit, seed_infra) | 12 | 3 785 |
| `tests/` (smoke, e2e suites, RBAC matrix, Python tests/seeders) | 21 | 2 073 |
| `simulations/` (4 mock servers + `simctl.sh`) | 12 | 763 |
| root files (README, AGENT, compose, Dockerfile, configs, `Films`, …) | 18 | 2 160 |
| `.github/workflows/ci.yml` | 1 | 25 |

## 2. By language (extension)

| Ext | Files | Lines |
|---|---:|---:|
| `.md` | 297 | 31 310 |
| `.php` | 222 | 25 807 |
| `.sql` | 14 | 5 113 |
| `.py` | 22 | 4 714 |
| `.sh` | 24 | 2 852 |
| `.css` | 12 | 1 571 |
| `.yml` + `.yaml` | 9 | 1 282 |
| `.js` | 10 | 725 |
| other text (html, ldif, tpl, json, conf, ini, toml, csv, …) | ~50 | ~2 500 |

## 3. Key sub-areas (for phases 01–04)

| Path | Files | Lines | Note |
|---|---:|---:|---|
| `kino/pages/` | 48 | ~610 | thin route wrappers (~13 L each) → controller/view |
| `kino/controllers/` | ~48 | ~4 800 | route controllers (Rev. 45 FE/BE split) |
| `kino/views/` | ~49 | ~5 900 | page templates |
| `kino/includes/` | 32 | ~6 700 | shared libs (auth, i18n, ai, rag, bridges, payments, pdf, mail, secrets, security, rss, …) |
| `kino/cli/` | 23 | ~3 900 | ops + seeders (`seed_all.php` orchestrator; 12 `seed_*`) |
| `kino/api/` | 4 | ~905 | REST v1 (`index.php` 460 L) + `openapi.yaml` + interactive docs + `ai.php` |
| `kino/sql/` | 11 | ~3 830 | `cinehausdb.sql` 1 682 L + archive seeds 01–07 + grants + setup |
| `kino/assets/` | 108 | ~2 400 | css 10 / js 10 / fonts 2 / img 86 (SVG/PNG/JPG/ICO) |
| `kino/tools/` | 7 | ~1 200 | generators (posters, icons, content/ai images, halls, sql seeds) |
| `docs/project/requirements/` | 167 | 16 798 | `archive/` 27 · `rcode_capture-code-implementer/` 140 (audit, analyse, doku, exdente, tempalet, **finel_prozese_plaung/**) |
| `docs/_project-templates/` | 100 | ~5 710 | canonical template suite (roles 23, blueprints 40, finops 9, tiers 7, workflows 6, skills 8) |
| `docs/architecture/guidelines/` | 8 | ~1 500 | router, coding rules, design system, infra, architecture |
| `docs/archive/flach/` | 12 | ~1 345 | Rev. 32 EN suite |
| `docs/guides/03_guides/` | 4 | 1 121 | `GUIDE.md` 230 · `GUIDE_Production.md` 152 · `GUIDE_Test_Environment.md` 617 · `LDAP_AUTH.md` 122 |
| `docs/reference/status_history/` | 7 | ~1 232 | incl. `effort_estimate_ai_vs_developers.md` 689 L |
| `docs/reference/finops/ledger.md` | 1 | 64 | budget SSoT (cap $20) |
| `docker/dev/` | 31 | ~2 640 | compose 402 L, bin 7 scripts, ldap templates/generated, mailcow docs, initdb |

## 4. Dev/test asset candidates (Workstream 3 / Phase 03)

| Candidate | Files | Lines | Used by (verify in Phase 03) |
|---|---:|---:|---|
| `tests/` | 21 | 2 073 | `AGENT.md` §5, docs, `.github/workflows/ci.yml`, `tools/` |
| `simulations/` | 12 | 763 | `GUIDE_Test_Environment.md` §4d, `simulations/simctl.sh`, admin UI docs |
| `docker/dev/` | 31 | 2 640 | docs/archive/flach, `tools/` stack model, Gui, preflight docs |
| `tools/` (dev-only) | 12 | 3 785 | Control Center, proxy, stack model/executor, code_audit, seed_infra, dashboard, `_gen_docs.py`, `install_lamp_ubuntu.sh` |
| `.github/workflows/ci.yml` | 1 | 25 | CI — inspect for `tests/` path references |
| `kino/cli/seed_*.php` + `kino/tools/*` | ~19 | ~4 500 | **stay in place** (app code) — wrapped by demo lifecycle script |

Non-code artifacts noticed: `kino/backups/cinehaus_20261212_133640.sql` (1 057 L DB backup),
`Films` (root file — check type), `tools/.docker_proxy_token` (1 L token file — check gitignore),
`kino/assets/img/ads/LGS_LOGO_copy.jpg`.

## 5. Checksums / notes

- `docs/00_future_project/` now contains only `README.md` (40 L) — its former content was **moved**
  (uncommitted) to `docs/project/requirements/` (`archive/`, `rcode_capture-code-implementer/`).
- `_project_projekt_manahmet tempalet/` exists ONLY under
  `docs/project/requirements/rcode_capture-code-implementer/` now (140 files incl. roles 22 + routing).
- Duplicate template trees: `docs/_project-templates/` (newer: + `blueprints/frontend|backend|api`,
  + `finops/openrouter_cline_project_template.md`, `openrouter_usage_analysis.md`) vs
  `…/_project_projekt_manahmet tempalet/` (older: no FE/BE/api blueprints, no those 2 finops files).
  → Phase 04 reconciles to `_project-templates/` as canonical.
