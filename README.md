# FULL_CINEMA_MANANAGTSYSTEM — Cinema Website & SaaS Platform

> **Project:** CINEHAUS — a modern cinema website with online seat booking and a
> point-of-sale (box office) system. Refactor of an old school project
> ("Filmpalast KinoX", 2017, PHP 7/MySQL) into a PHP 8.5 / MariaDB 11.4
> application without any framework, bundler or CDN.
> Primary documentation language: **English** (code, docs, folder names).
> **Revision waves:** implemented through **Rev. 85** — Rev. 63 member area,
> **Rev. 64** deterministic asset pipeline & classics browse, Rev. 68–70 POS
> workspace + two-mode clean install / Dev/Test seed bundle, **Rev. 72** POS
> payment fixes, Externe Portale / Externe Services, LDAP SSO bridge, luxury UI
> layer, modern interactive statistics and expanded accounting, **Rev. 80**
> Externe Services accordion, Mein Konto tabs, strict CineClub gate and
> collapsible POS film-select, **Rev. 83** unified luxury UI + MariaDB isolation +
> 5-container split, **Rev. 84** CineHouse expansion (gastronomy/bar/payroll),
> **Rev. 85** IAM/i18n/multi-instance hub + standalone ContainerControl
> (see `docs/reference/status_history/development_history.md`).

## Repository overview

```
FULL_CINEMA_MANANAGTSYSTEM/
├── app/                        # PHP application (front controller, MVC)
│   ├── index.php               #   front controller — routes via ?seite=<route>
│   ├── config.php / db.php     #   .env loader / PDO (+ legacy mysqli shim)
│   ├── api/                    #   REST API v1 (token auth) + OpenAPI spec
│   ├── assets/                 #   CSS design system (ch-*), vanilla JS, fonts, images
│   ├── cli/                    #   ops + seed CLIs (install_clean.php, seed_all.php, …)
│   ├── controllers/            #   MVC controllers (business logic per route)
│   ├── includes/               #   shared logic (auth/RBAC, i18n, payments, POS, …)
│   ├── knowledge/              #   RAG knowledge base (markdown)
│   ├── pages/                  #   route entry files (thin MVC delegators)
│   ├── sql/                    #   cinehausdb.sql — ONE consolidated schema + migrations
│   ├── tools/                  #   asset/poster/SQL generators
│   └── views/                  #   output templates
├── database/
│   └── seeds/dev_test/         # Dev/Test seed bundle (Mode B — NEVER production)
│       ├── sql/                #   SQL-only seed files (accounts, bulk, archives…)
│       ├── seed_manifest.json  #   machine-readable seeder list + ID bands
│       └── run_dev_test_seeds.sh
├── scripts/                    # One-command helpers: test_setup.sh · test_reset.sh · seed_dev.sh
├── docker/                     # Production Apache vhost + local LAMP vhost templates
├── docker-compose.yml          # Production stack (web :8090 + MariaDB + Stalwart mail)
├── docker-compose.dev.yml      # Quick Dev/Test stack (web :8081 + MariaDB, project cinehaus-quickdev)
├── Dockerfile                  # PHP 8.5 + Apache production/dev image
├── dev_and_test/               # Full dev tooling: docker_containers/ (full dev stack, apps split, sim fleet),
│                               #   tests/, simulations/, services/sim_base/, cinema_containercontrol_py/
│                               #   (standalone GUI), tools_dev/ (docker proxy, code audit), credentials/
├── docs/                       # All project documentation (English) — index: docs/README.md
│   ├── architecture/           #   agent-routing, coding-guidelines, ADRs, knowledge base
│   │   └── guidelines/         #     frozen copies: GUIDELINES, CODING_GUIDELINES, ARCHITECTURE, DESIGN_SYSTEM
│   ├── guides/                 #   setup/ (quick_start, seed_dev_test), operations/ runbooks, 03_guides/ production guides
│   ├── project/topics/         #   open topics, wave registers, audit reports (99_undievinet/)
│   ├── archive/                #   architecture_v2/, flach/, legacy/, superseded/
│   ├── reference/              #   status_history/, finops/ ledger, deepdrift_reports/, openapi/
│   └── templates/              #   requirement/document templates + template-library snapshots
├── workflows/                  # AI agent slice protocol (roles: docs/templates/roles/)
├── AGENTS.md · AGENT.md        # Binding agent execution contract + project operating rules
├── PROJECT_PROFILE.yaml        # Capability & tool binding for AI agents
├── LICENSE                     # MIT
├── test_credentials.md         # (gitignored) fictional test logins are documented in dev_and_test/credentials/
└── .github/workflows/ci.yml    # CI pipeline
```

## Quick start — Production (clean install, NO demo data)

```bash
cp .env.example .env    # set KINO_DB_PASS (+ KINO_DB_ROOT_USER/PASS for DDL)
# 1) DB account + grants (root):      mariadb -u root < app/sql/00_setup_db_and_users.sql
# 2) Clean install (schema, demo rows skipped, initial admin only):
php dev_and_test/tes_seed/install_clean.php --login='admin' --password='<strong-min-10-chars>'
# 3) Serve app/ with Apache (DocumentRoot). Full guide: docs/guides/setup/quick_start.md
```

The clean install provisions **only** the website admin (`Rolle='mgmt'`) and the
DB account `cinehaus_app` (DML-only). All cinema master data (operator, halls,
films, showtimes, snacks, pricing, staff) is configured afterwards in the admin UI.

## Quick start — Dev/Test (Docker, one command)

```bash
bash scripts/test_setup.sh --clean       # clean baseline (schema + admin only)
bash scripts/test_setup.sh --with-demo   # + full demo dataset (seed_all.php)
bash scripts/test_reset.sh --with-demo   # tear down + fresh seed (destructive)
```

- Quick stack: `docker-compose.dev.yml` — web on http://localhost:8081, MariaDB 11.4
  (phpMyAdmin via `--profile tools` on :8082).
- Full dev stack (LDAP, Nextcloud, Stalwart, payment simulators, Control Center):
  `dev_and_test/docker_containers/` — see `dev_and_test/README.md`.
- Dev/Test seed bundle (Mode B, never production): `database/seeds/dev_test/`.
- Guides: `docs/guides/setup/quick_start.md` · `docs/guides/setup/seed_dev_test.md`.

## Tech stack

| Component | Usage |
|---|---|
| PHP | ≥ 8.5 (`php:8.5-apache`, `pdo_mysql`, `ldap`, `intl`) — no framework, no Composer |
| Database | MariaDB 11.4 — single idempotent schema `app/sql/cinehausdb.sql` (root import) |
| Frontend | Custom `ch-*` design system, vanilla ES modules, no bundler, no CDN |
| Auth | Roles `kunde` ⊂ `mitarbeiter` ⊂ `mgmt` + RBAC (`hat_recht()`/`requireRecht()`) |
| POS | Standalone cash register workspace (`?seite=admin_pos`) with interactive seat map |
| Payments/E-mail | Provider abstraction (simulation Docker mocks / live) + pure-PHP PDF receipts |
| Integration | REST API v1 (`app/api/index.php`, token via env), signed webhooks, CSV export |
| i18n | German default with DE/EN switch (`app/includes/i18n.php`); admin/management UI bilingual since Rev. 83 (`__t()`) |

## Documentation map

- Feature catalogue (grouped: features · simulation fleet · Dev/Test · production): [`FEATURES.md`](FEATURES.md)
- Agent contract: [`AGENTS.md`](AGENTS.md) · [`AGENT.md`](AGENT.md) — template-library alignment table in `AGENT.md` §11d (local template library `../AI_PROJECT_TEMPLATES`, v1.13.0)
- Start here: [`docs/README.md`](docs/README.md)
- Setup: [`docs/guides/setup/quick_start.md`](docs/guides/setup/quick_start.md) (clean) ·
  [`docs/guides/setup/seed_dev_test.md`](docs/guides/setup/seed_dev_test.md) (seeded)
- Operations: [`docs/guides/operations/production_runbook.md`](docs/guides/operations/production_runbook.md)
- Guidelines (binding): [`docs/architecture/guidelines/CODING_GUIDELINES.md`](docs/architecture/guidelines/CODING_GUIDELINES.md)
- Open topics & audit: [`docs/project_planning/topics/`](docs/project_planning/topics/)
- Latest audit: [`docs/project_planning/topics/99_undievinet/AUDIT_AND_CLEANUP_REPORT.md`](docs/project_planning/topics/99_undievinet/AUDIT_AND_CLEANUP_REPORT.md)
- Deepdrift audit (2026-12-24): [`docs/reference/deepdrift_reports/`](docs/reference/deepdrift_reports/) · root system docs:
  [`SYSTEM_OVERVIEW_AND_SITEMAP.md`](docs/reference/SYSTEM_OVERVIEW_AND_SITEMAP.md) ·
  [`DOCKER_AND_INFRASTRUCTURE.md`](DOCKER_AND_INFRASTRUCTURE.md) ·
  [`SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md`](docs/guides/operations/SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md) ·
  [`INTERFACES_AND_DEPRECATED_AUDIT.md`](docs/reference/INTERFACES_AND_DEPRECATED_AUDIT.md)

## Security notes (for operators)

- Secrets live in `.env` / environment variables **only** (`.env` is gitignored);
  `app/config.php` contains no hardcoded passwords. Rotate all passwords before going live.
- The DB app user `cinehaus_app` is **DML-only** by design (no DDL) — schema changes as root.
- `dev_and_test/credentials/` holds **fictional** dev-test logins only; production never imports it.
- See [`docs/guides/03_guides/GUIDE_Production.md`](docs/guides/03_guides/GUIDE_Production.md) (production checklist).

## License

MIT — see [`LICENSE`](LICENSE). Third-party content (movie posters, fonts) keeps its own terms.

## Rev. 84 — CineHouse Enterprise Expansion (2026-12-24)

Public brand **CineHouse**: luxury gastronomy & bar pages, workforce surcharges & DATEV cost
centers, dev/sim account isolation, optional Nextcloud Talk page and an RBAC-scoped management
AI chat. Wave register:
`docs/project_planning/topics/00_OPEN_TOPICS/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md`.

## Rev. 85 — IAM, i18n & Multi-Instance Hub + ContainerControl (2026-12-24)

Rev. 85: permission-union engine (`Department`/`DepartmentRecht` in `auth.php`), LDAP
staff seed (`dev_and_test/tes_seed/seed_rev85.php`), multi-instance service hub
(`ServiceIntegrationInstance`/`ServiceEndpoint`/`ServiceSyncLog`), bilingual
navigation, routes `admin_iam`, `admin_services`, `admin_fanshop`, `admin_templates`,
`admin_halltech`, `admin_imdb`, `admin_organizations`, `fanshop`, `api_rev85`; standalone
**Cinema ContainerControl** GUI (`dev_and_test/cinema_containercontrol/`).
Deepdrift audit (2026-12-24): root system docs + reports in `docs/reference/deepdrift_reports/`.
Feature catalogue: [`FEATURES.md`](FEATURES.md) · dated metrics: [`SYSTEM_OVERVIEW_AND_SITEMAP.md`](docs/reference/SYSTEM_OVERVIEW_AND_SITEMAP.md).

## Operator quick-reference cheat sheet (Rev. 112)

| Action | Command / route |
|---|---|
| Start full dev stack | `(cd dev_and_test/docker_containers && docker compose up -d --build)` |
| Stack status (read-only) | `(cd dev_and_test/docker_containers && docker compose ps)` |
| Start payment simulators | `bash dev_and_test/simulations/simctl.sh start --alle` |
| Stop all simulators | `bash dev_and_test/simulations/simctl.sh stop --alle` |
| Start simulation fleet | `(cd dev_and_test/docker_containers && docker compose -f docker-compose.sim.yml --profile sim up -d)` |
| AI media toolbox — help | `python -m docs.toolbox.ai_toolbox --help` |
| AI media toolbox — config popup | `python -m docs.toolbox.ai_toolbox config-ui` |
| AI media toolbox — status | `python -m docs.toolbox.ai_toolbox status` |
| AI media toolbox — generate | `python -m docs.toolbox.ai_toolbox generate --type image --preset movie_poster --prompt "..."` |
| Backfill placeholder posters | `php dev_and_test/tes_seed/backfill_posters.php --dry-run` |
| Management Center | http://localhost:8098 |
| Simulation & test containers | `?seite=admin_sim_containers` |
| POS terminal registry | `?seite=admin_pos_registry` |
| Interactive display registry | `?seite=admin_display_registry` |
| Film management | `?seite=admin_films` |
| Quality gate | `bash dev_and_test/tests/quality_gate.sh` |
| Smoke test | `bash dev_and_test/tests/smoke.sh http://localhost:8081` |

## Rev. 112 — AI Media Toolbox, POS/Display Registry & Poster Lifecycle (2026-12-28)

Rev. 112 adds the universal **AI Media Generation Toolbox** (`docs/toolbox/ai_toolbox/`) with a
manual API-key Config Settings Popup, cinema aspect-ratio presets, budget guardrails, a fast
status dashboard and direct cinema media pool import. The **Admin Suite container** was relabeled
**Management** in the container registry (Docker container name preserved). New **POS & Display
Integrations** registries (1:n, kiosk lock, offline fallback) live under
System & Infrastruktur. Movie posters now use **`app/media/movies/poster/`** (originals) and
**`app/media/movies/placeholderposter/`** (titled placeholders); a backfill CLI is included.
