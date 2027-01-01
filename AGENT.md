# AGENT.md — Operating rules for AI agents (CINEHAUS)

> Read this first. Deep detail lives in `docs/` — start at `docs/README.md` (central index)
> and read only the file you need (`docs/architecture/agent-routing.md` §2 routing table; frozen copy: `docs/architecture/guidelines/GUIDELINES.md` §2).
> Hard code rules: `docs/architecture/guidelines/CODING_GUIDELINES.md` + code style `docs/architecture/code-style-guide.md`.
> Stack/flows: `docs/architecture/guidelines/ARCHITECTURE.md`. Task cards: `docs/architecture/guidelines/PROMPT_TEMPLATES.md`.
> Project language: **English** (code, comments, commits, docs). Rev. 112 · Dec 2026.

## 1. Output contract (hard rules)

| # | Rule |
|---|---|
| 1 | Reply with the requested artefact only: code, unified diff, or the direct technical answer. |
| 2 | No greeting, no apology, no "I will now…", no task restatement, no closing summary, no follow-up offer, no emoji. |
| 3 | Max 3 lines of prose per change — only non-obvious decisions, risks, or `UNVERIFIED:` notes. |
| 4 | Prefer a unified diff or the replaced function/block. Send a whole file only if new or >70 % changed. |
| 5 | Never invent paths, symbols, endpoints, table/column names, CLI flags or ports. Grep first; if absent, say so. |
| 6 | Ask back only when a wrong guess destroys data or needs a client decision. Otherwise pick the conservative option and flag it in one line. |

## 2. Context economy

1. `grep -rn "symbol" app/ dev_and_test/tests/ tools/ docs/` before reading anything.
2. Read **line ranges** (`start_line`/`end_line`), typically 40–120 lines — never whole files on spec.
3. Batch independent reads/searches in one step; do not re-read a file you just edited.
4. One task → one doc from the routing table in `docs/architecture/guidelines/GUIDELINES.md` §2.
5. Prefer `git --no-pager diff --stat`, `ls`, `wc -l`, `grep -c` over dumping content.
6. Stop gathering context as soon as the acceptance command is writable.

## 3. Repository map

| Path | Content |
|---|---|
| `app/index.php` | Front controller. Routes = backed enum `Seite` (`?seite=<route>`) + legacy alias map. |
| `app/pages/` | Route entry files (public + `admin_*`). Rev. 45 MVC split: most pages are thin delegators to `app/controllers/` (logic) + `app/views/` (output); legacy one-file pages remain (H-1 migration open). |
| `app/includes/` | Shared logic: `auth`/RBAC, `header`/`footer`, `i18n`, `integrations`, `poster`, `ai`/`rag`/`llm_bridge`/`image_bridge`, `ldap_client`/`nextcloud_client`, `payments`, `pdf`, `mail`, `secrets`, `security`, `rss`; **Rev. 53:** `seats_lock` (5-min seat holds), `pricing_rules` (dynamic pricing), `loyalty` (points engine), `qr_ticket` (e-ticket payload), `webhooks` (retry queue + broadcast). |
| `app/db.php` | `pdo()` (native PDO), `db()` mysqli-compat shim (legacy only), `konfiguration()`. |
| `app/config.php` | `.env` loader + config array. **No secrets in code.** |
| `app/api/index.php` | REST API v1: own router, `X-API-Token`, 23 endpoints, rate limit 300 req/min/IP, brute-force lockout (Rev. 46/K-2), error envelope `{error:{code,message}}` + legacy `{fehler,code}` (H-5). |
| `app/api/openapi.yaml` | API spec — keep in sync with route changes. |
| `dev_and_test/tes_seed/` | 23 ops/seed CLIs; `seed_all.php` orchestrates the seeders. |
| `app/tools/` | Generators: posters/trailers, icons, content/AI images, SQL seed files. |
| `app/sql/cinehausdb.sql` | THE schema (33 tables, idempotent) + static test data. Root import only. |
| `app/assets/` | `css/` (`ch-*` design system, tokens), `js/`, `fonts/`, `img/` (posters, icons, seat plans). |
| `dev_and_test/` (Rev. 46) | **Centralized dev/test assets** — `tools_dev/` (legacy Control Center shim, Docker proxy, stack model/executor, `code_audit.py`, `seed_infra.sh`), `cinema_containercontrol_py/` (Python GUI, `customtkinter`; no Rust source in the current tree — see roadmap N-11), `docker_containers/` (dev stack, 9 services + profiles, `bin/preflight.sh`, `bin/ldap-render.sh`, `bin/db-sync-credentials.sh`, `bin/db-ensure-schema.sh`, LDIF templates), `dev_and_test/tests/` (`smoke.sh`, `api_smoke.php`, `e2e_*`, `rbac_matrix.csv`), `dev_and_test/simulations/` (4 mock servers + `simctl.sh`), `dev_and_test/e2e/` (pytest suite: `test_all_services_auth.py`, `conftest.py`, `ldap_proxy.php`), `bin/demo.sh` (demo-data lifecycle). **No compat symlinks:** the legacy root paths (`tools`, `tests`, `simulations`, `docker/dev`) were removed in Rev. 46 — only the canonical `dev_and_test/...` paths are valid. |
| `dev_and_test/tes_seed/` seeders | `seed_all.php` etc. stay app code; run via `bash dev_and_test/bin/demo.sh seed` (or `docker exec cinehaus-web php cli/seed_all.php`). |
| `database/seeds/dev_test/` | **Dev/Test seed bundle** (Mode B, never production): `sql/` seed files, `seed_manifest.json`, `run_dev_test_seeds.sh`, `README.md`. Clean install (Mode A) = `dev_and_test/tes_seed/install_clean.php`. |
| `scripts/` | One-command Dev/Test helpers: `test_setup.sh [--clean\|--with-demo]`, `test_reset.sh`, `seed_dev.sh`. |
| `docker-compose.dev.yml` | Quick Dev/Test stack (web :8081 + MariaDB 11.4, project `cinehaus-quickdev`; separate from the full `dev_and_test/docker_containers/` stack). |
| `docs/` | Themed English docs — **central index: `docs/README.md`**. Single active hub: `docs/project/` — `topics/` (9-domain hub + wave registers) · `features/` (active feature waves) · `requirements/` · `roadmap/`; completed + full-detail milestones (Rev. 114/120/121): `docs/completed/milestones/`; architecture: `docs/architecture/` (incl. `code-style-guide.md`, `adr/`, `knowledge/`); mockups: `docs/design/mockups/`; setup guides: `docs/guides/setup/quick_start.md` (clean) + `docs/guides/setup/seed_dev_test.md` (seeded); reference: `docs/reference/` (incl. `audit/`); interactive map: `docs/interactive_map/`; toolbox (frozen): `docs/toolbox/`; archive summaries: `docs/archive/*/SUMMARY.md`. |

## 4. Fast facts

- Stack: PHP 8.5 + MariaDB 11.4, Apache `mod_php`. **No framework, no Composer, no build step, no CDN.**
- Rev. 53: **52 routes**, **41 tables**; seat holds (`Sitzsperre`, 5 min), dynamic pricing (`Preisregel`), loyalty (`TreuePunkte`), `Reservierung.QrHash`. Admin pages: `admin_pricing_rules`, `admin_loyalty`, `admin_webhooks` (permissions `pricing.manage`, `loyalty.manage`, `webhooks.manage` — mgmt-only). Status doc: `docs/project/topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md`.
- Rev. 54: **53 routes** (+ `admin_scan` QR ticket scan, permission `tickets.scan`); `IDX_Reservierung_Status_GeaendertAm`; guideline docs `SECURITY_AUDIT.md` / `TESTING_AND_QA.md` / `LANGUAGE_AND_RBAC_GOVERNANCE.md`.
- Rev. 55: loyalty redemption at checkout (`loyalty_redeem`).
- Rev. 83: **78 enum route cases** (measured 2026-12-24; audit + slice register in `docs/project/topics/00_OPEN_TOPICS/Rev83_Unified_Luxury/`); Boutique Cinema tokens, 5-container apps compose (`dev_and_test/docker_containers/docker-compose.apps.yml`), internal service API (`app/api/internal.php`, contract `docs/reference/openapi/cinehaus-internal-api-v1.yaml`), new routes `faq`, `admin_erp_sync`, `admin_shifts`, `admin_setup`, guarded schema blocks `Schicht` + `Snack.NameEn`.
- Rev. 84: **87 enum route cases** (measured 2026-12-24; wave register in `docs/project/topics/00_OPEN_TOPICS/Rev84_CineHouse_Expansion/`); public brand CineHouse (obsidian canvas `#090A0F`/`#12141D`, crimson→amber brand gradient, `.ch-scope-lux` champagne scopes, `cinehouse.css`); routes `gastronomie`/`restaurant`, `bar`/`lounge-bar`, `admin_restaurant`, `admin_bar`, `admin_floors`, `admin_talk`, `admin_ai_chat` + JSON `chat_mgmt_send`/`chat_mgmt_status`; **77 tables** (+`MenuItem`, `MenuPlan`, `DiningTable`, `TableReservation`, `BarDrink`, `BarPreorder`, `Holiday`, `TipPool`, `OpsZone`); `Benutzer.AccountMode` + `RecordMode` (D6), halls 10–15 (`club`), `payroll_rules.php`, Talk flag (`talk`), RBAC-RAG (`WikiArtikel.Visibility`); dev/sim accounts `cli/seed_mode_accounts.php` (#88001/#88002); ADRs in `docs/architecture/adr/`, knowledge in `docs/architecture/knowledge/`.
- Rev. 85: **96 enum routes**, **89 tables** (measured 2026-12-24; wave register `docs/project/topics/00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration/`); permission union (`Department`/`DepartmentRecht` in `auth.php`), `seed_rev85.php` (+7 modules), multi-instance hub (`integration_orchestrator.php`, `includes/sync/`, 6 local instances), standalone GUI `dev_and_test/cinema_containercontrol/` (registry v2, 63 targets). **38 simulation services** (33 fleet + pos-simulator + 4 host mocks; `docker-compose.sim.yml`). System docs in repo root: `SYSTEM_OVERVIEW_AND_SITEMAP.md`, `DOCKER_AND_INFRASTRUCTURE.md`, `SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md`, `INTERFACES_AND_DEPRECATED_AUDIT.md`; audit reports `docs/reference/deepdrift_reports/01…06`.
- Rev. 86: `dev_and_test/cinema_containercontrol/` rewritten as a **native Rust desktop GUI** (eframe/egui + tokio; `Cargo.toml` + `src/` ~28 modules); legacy Python package removed in Rev. 87; **current tree (2027-01-01) holds only `dev_and_test/cinema_containercontrol_py/` (Python) — no Rust source, see `docs/project/roadmap/bugfixes/01-audit-reconciliation.md` N-11**; shared `container_registry.json` v2 (63 services) unchanged; gates `cargo check` · `cargo clippy` · `cargo test`; wave register `docs/project/topics/00_OPEN_TOPICS/Rev86_ContainerControl_Rust/`; ADR `docs/architecture/adr/ADR-Rev86-01-*`.
- Rev. 87: remediation wave (`docs/project/topics/00_OPEN_TOPICS/Rev87_Remediation/`) — `.env`/compose `KINO_DB_ROOT_PASS` fix, Authentik server/worker non-empty secret fallbacks, LDAP-only staff seed cleanup (`seed_personal.php`/`seed_bulk.php` + `02_app_accounts.md`), login page SSO button removed (single credential form, mode-aware post-login landing), split-stack root landing `modus_start_route()` (:8081/:8098/:8099/:8100), ContainerControl 59-service registry (monolith `web` + quick-dev removed), Rust UI scale overhaul, Python GUI entry removed (forwarder only), **apps split merged into `docker-compose.yml`** (`docker-compose.apps.yml` deleted; monolith `web` behind profile `legacy-web`, `ldap` un-gated → `docker compose --profile sso up -d --build` starts db + ldap + 5 apps + authentik×4), LDAP group lookup across `ou=roles`/`ou=departments`.
- Rev. 112: **AI Media Toolbox** (`docs/toolbox/ai_toolbox/`) — Python CLI with manual API-key Config Settings Popup (`config-ui`), 5 built-in providers (OpenRouter, fal.ai, Replicate, OpenAI, Stability AI), cinema presets (movie_poster 2:3, display_landscape 16:9, display_portrait 9:16, marketing_banner 21:9), budget guardrails and fast `status` dashboard. **Admin Suite container relabeled Management** in the container registry (Docker name `cinemagsys-admin-suite` preserved). **POS & Display Integrations** (1:n registries `admin_pos_registry`, `admin_display_registry`; kiosk lock, offline fallback); menu group `pos_display`. **Movie poster lifecycle** — originals in `app/media/movies/poster/`, titled placeholders in `app/media/movies/placeholderposter/`; backfill `dev_and_test/tes_seed/backfill_posters.php`; simulation state engine `dev_and_test/simulations/sim_state.json`.
- Rev. 114: **Multi-instance device registration, live monitoring & Display Configurator** — 4 tables (`device_counters`, `devices`, `master_configs`, `display_configs`), `includes/device_registry.php`, public device API `?seite=api_device_public` (register/status/heartbeat/config), routes `pos` + `admin_device_registration` (devices.manage) + `admin_display_config` (displays.configure), unified pairing lock on `/pos` + `/display`, 15 s heartbeat (offline > 30 s), launcher Sections 1 (new instance) + 2 (registered devices); docs `docs/completed/milestones/rev114-device-registration-display-config/`.
- Rev. 57: **single-tenant cleanup** — removed the multi-tenant (`Mandant`, `includes/tenant.php`, `admin_tenant`, `tenant.manage`), staff-shift (`Schicht`, `includes/shifts.php`, `admin_shifts`, `shifts.manage`), analytics (`TagesKPI`, `includes/analytics.php`, `admin_analytics`, `analytics.view`, `cli/aggregate_kpi.php`) and AI-forecast (`Prognose`, `includes/forecasting.php`, `admin_forecasting`, `forecasting.view`) extensions. No multi-tenant code remains.
- DB `cinemagsys`; app user `cinehaus_app` is **DML-only** → schema changes only via root import.
- Auth: roles `kunde` ⊂ `mitarbeiter` ⊂ `mgmt` plus RBAC (`hat_recht()`, `requireRecht()`, `seiten_recht_map()`).
- Integrations (LDAP, Nextcloud, simulators, LLM) are switchable:
  `integration_enabled()` resolves `dev_and_test/docker_containers/integrations.json` → `CINEHAUS_INTEGRATION_*` → OFF.
- Container control: CLI or the CINEHAUS Control Center only. The web admin has
  a read-only page `admin_containers` (dev/simulation); the Docker proxy
  exposes no start/stop/delete endpoints.
- Secrets: `.env` only (gitignored). `test_credentials.md` is committed and **fictional only**.
- Ports: app 8081 · phpMyAdmin 8082 · Nextcloud 8080 · phpLDAPadmin 8085 · simulators 8181–8184 · prod web 8090.

## 5. Commands (verified)

```bash
# setup (once)
cp .env.example .env      # KINO_DB_*  ·  dev stack: cp dev_and_test/docker_containers/.env.example dev_and_test/docker_containers/.env

# gates — run before every commit
bash dev_and_test/tests/quality_gate.sh   # Rev. 46/H-4: php -l sweep + bash -n + py_compile
                                          # + code_audit.py + PHPStan level 5 (phpstan.neon)
php -l <file>                          # PHP syntax (single file)
bash -n <script>                       # shell syntax
python3 -m py_compile <file>           # Python syntax
python3 dev_and_test/tools_dev/code_audit.py            # repo-wide style/secret gate (must exit 0)

# tests (canonical paths in dev_and_test/ — the legacy symlinks were removed in Rev. 46)
bash dev_and_test/tests/smoke.sh http://localhost:8081   # baseline 33 curl-only / 47/49 with DB client
bash dev_and_test/tests/e2e_admin_shell.sh               # Rev. 42: all 17 admin-shell routes 200
bash dev_and_test/tests/e2e_core_only.sh                 # S0: core works with all integrations OFF
bash dev_and_test/tests/e2e_rbac.sh                      # role/permission matrix
php dev_and_test/tests/api_smoke.php "film&id=11"
python3 -m unittest discover -s dev_and_test/tests

# schema + seeds (idempotent, fixed ID bands)
sudo mariadb -u root < app/sql/cinehausdb.sql
php dev_and_test/tes_seed/webhook_cron.php                 # Rev. 9/46: webhook delivery + retry queue (cron every 5 min)
php dev_and_test/tes_seed/seed_all.php                     # all account/demo data
php dev_and_test/tes_seed/seed_all.php --ohne=news,films   # skip modules
php dev_and_test/tes_seed/seed_all.php --mit-synthetic     # + synthetic band 50000–79999
php dev_and_test/tes_seed/seed_sim_test_data.php --benutzer=45

# dev stack — STRICT lifecycle: always via docker compose from dev_and_test/docker_containers
# (docs/architecture/guidelines/DOCKER_STACK_LIFECYCLE.md; docker compose ps = read-only status,
#  never create/stop/remove containers directly with docker rm/stop or docker ps)
bash dev_and_test/docker_containers/bin/stack.sh start|stop|clean|status   # all-in-one manager — starts sso+nextcloud+erp (README.md)
bash dev_and_test/docker_containers/bin/preflight.sh
# Rev. 94: the stack .env sets COMPOSE_PROFILES=sso,nextcloud,erp — the plain commands below
# start/stop the COMPLETE stack (core split stack + Nextcloud :8080 + ERP: Dolibarr :8092, Invoice Ninja :8093).
(cd dev_and_test/docker_containers && docker compose up -d --build)                          # start / rebuild (complete stack)
(cd dev_and_test/docker_containers && docker compose --profile sso --profile nextcloud --profile erp up -d --build)   # explicit profiles
(cd dev_and_test/docker_containers && docker compose --profile "*" stop)                     # stop (keep containers)
(cd dev_and_test/docker_containers && docker compose --profile "*" down --remove-orphans)    # delete containers/networks (volumes kept)
(cd dev_and_test/docker_containers && docker compose --profile "*" down -v --remove-orphans) # full reset (wipes volumes)
(cd dev_and_test/docker_containers && docker compose ps)                                     # read-only status
docker exec cinehaus-web php cli/seed_all.php           # or: bash dev_and_test/bin/demo.sh seed
bash dev_and_test/bin/demo.sh import|reset --yes|seed|status   # Rev. 46 demo-data lifecycle
bash dev_and_test/simulations/simctl.sh start stripe|--alle
bash dev_and_test/simulations/simctl.sh stop  stripe|--alle

# Rev. 112: AI media toolbox (Dev/Test only) + poster backfill
python -m docs.toolbox.ai_toolbox --help
python -m docs.toolbox.ai_toolbox config-ui      # manual API-key Config Popup
python -m docs.toolbox.ai_toolbox status         # fast status dashboard
python -m docs.toolbox.ai_toolbox menu           # interactive terminal menu
php dev_and_test/tes_seed/backfill_posters.php --dry-run       # placeholder poster backfill preview
php dev_and_test/tes_seed/backfill_posters.php                 # execute placeholder backfill
```

## 6. Code rules (summary — full list: `docs/architecture/guidelines/CODING_GUIDELINES.md`)

1. New DB code: `pdo()->prepare(…)->execute([…])`. The `db()` shim is legacy only — no new `bind_param`.
2. Escape every output with `e($v)`. Forms: `csrf_token()` + `csrf_verify()`. Protected pages: `requireRolle('mgmt')` or `requireRecht('<key>')`.
3. State changes call `audit('aktion', 'objekt', 'detail')`.
4. External clients return `['ok'=>bool,'data'=>mixed,'error'=>string]` and **never throw**; guard with `integration_guard('<name>')`.
5. UI strings: `__t('Deutsch','English')`; German stays the default locale.
6. No new dependencies (PHP stdlib/extensions, Python stdlib + `customtkinter`; Dev/Test GUI: Python `customtkinter` — the Rev. 86 Rust package is not in the current tree), no new SQL file, no new top-level folder. **Exception (client order Rev. 46):** `dev_and_test/` is the designated home for all non-production assets (tests, simulations, dev Docker stack, dev tooling, demo lifecycle) — new dev/test assets go there, never into `app/`.
7. `declare(strict_types=1);`, 4 spaces, ≤120 cols, UTF-8/LF, final newline.
8. Revision markers in comments: `// Rev. N: <why>` — numbering must match the docs.
9. `$panelAktiv` must be set by the router (`index.php`) before any admin shell include. Sub-pages render their `<h1 class="ch-title">` only when `$inAdminShell` is empty/false.

## 7. Workflow per task

1. Identify the 1–3 files from the map or a grep. Do not restate the task.
2. Apply the smallest diff that satisfies the acceptance command.
3. Run the gates from §5 that apply. No retry loops: after a second failure, stop and report failing line + cause (≤2 lines).
4. Report: files changed + verification result (+ optional `UNVERIFIED:` note). ≤3 lines.
5. Docs: touch `docs/README.md` (index) and `docs/reference/status_history/current_state.md` (chapter 3x) only when behaviour, files or schema changed.

## 8. Definition of done

- [ ] `php -l` / `bash -n` / `python3 -m py_compile` clean on touched files
- [ ] `python3 dev_and_test/tools_dev/code_audit.py` exits 0
- [ ] Relevant test green (`smoke` baseline 47/49 — the 2 failures are pre-existing seat data)
- [ ] No secret outside `.env`; `test_credentials.md` stays fictional
- [ ] Diff limited to task scope (`git --no-pager diff --stat`)
- [ ] Language & RBAC governance rules satisfied (see §9)

## 9. Language & RBAC governance (Rev. 43 — mandatory)

| # | Rule |
|---|---|
| 1 | **Codebase English Mandate:** all code, comments, DB schemas, API contracts, folder names, commits, and technical docs must be **exclusively English**. |
| 2 | **Bilingual Content Exception:** Knowledge Base articles and News must exist as synchronized DE/EN pairs. |
| 3 | **Bilingual everywhere (Rev. 83, ADR-Rev83-04c):** public pages follow the active `locale` (de/en); the admin/management UI is bilingual too (DE primary, EN secondary) via `__t()` — overrides the former "admin stays German" rule. |
| 4 | **RBAC Membership Visibility:** staff (`mgmt`/`mitarbeiter`) must NEVER see membership offers or "Become a Member" CTAs. Non-member users see them; active members see benefits but no CTA. |

Full governance doc: `docs/architecture/guidelines/LANGUAGE_AND_RBAC_GOVERNANCE.md`

## 10. Never

- Add frameworks, Composer, npm, CDNs or a build step.
- Create a second SQL/migration file, or edit the schema without the guarded
  `IF NOT EXISTS` / `information_schema` pattern.
- Bypass the Rev. 53 helpers: seat operations go through `sitz_sperren()`/
  `sitz_entsperren()`/`gesperrte_sitze_holen()` (`includes/seats_lock.php`);
  ticket prices only via `dynamischen_preis_berechnen()`
  (`includes/pricing_rules.php`); loyalty grants via `punkte_gutschrift()`.
- "Fix" the 2 known smoke deviations (seat data) without a client decision.
- Write real credentials anywhere except `.env`.
- Rename routes/files without an alias in `app/index.php` and an index update.
- Claim a command passed when you did not run it.
- Show membership content to staff (Rule 4 violation).
- Use German identifiers in **new** code (Rule 1 violation — existing German DB columns stay for backward compatibility).
- Run any repository-mutating Git command — no `git add/commit/push/pull/merge/branch/reset/checkout/stash` and no `gh`; all Git/GitHub actions are **manual by the user** (read-only `git status` at most). See §11.

## 10. Escalate instead of guessing

Data-destructive DDL/DML · client-visible pricing/legal texts · new external service ·
changes to the integration-flag contract · anything requiring a Docker host you
cannot reach.

## 11. Requirement lifecycle — project/ → completed/ (mandatory)

Two documentation hubs with a strict boundary (restructured 2027-01-01):

| Folder | Role |
|---|---|
| `docs/project/` | **Single active hub** — `topics/` (9-domain hub; intake `topics/_New_Topics.md` + `topics/Open_New_Topics.md` + `topics/01_Vision_and_Concept/05_topic_intake_queue.md`; wave registers `topics/00_OPEN_TOPICS/`; wave templates `topics/_project-templates/`) · `features/` (active feature waves, e.g. `refactor_media_data_separation/`) · `requirements/` (active execution: `requirement_<name>/`, planning, implementation, completion report + `/docs` sync) · `roadmap/` |
| `docs/completed/` | **Completed lifecycle** — `requirements/` (folders with `completion_report.md`) · `milestones/` (full-detail docs of the last 2 milestones: Rev. 114/120/121) · `plans/` + handoff archive |

Templates: `docs/templates/` (global requirement lifecycle — `01_template_requirement.md`,
`03_template_analysis.md`, `04_template_completion_report.md`).

### 11a. `_New_Topics.md` → `requirement_<name>.md` (automated intake)

When the user adds items (`1…n`) to `docs/project/topics/_New_Topics.md` and
triggers processing, the agent must:

1. Consult `docs/project/topics/README.md`, this `AGENT.md`,
   `docs/project/topics/_project-templates/` and `docs/templates/` first.
2. For each `[NEW]` item generate a standardized `requirement_<name>.md`
   (`docs/templates/01_template_requirement.md`) and file it per the intake
   queue conventions (`docs/project/topics/01_Vision_and_Concept/05_topic_intake_queue.md`).
3. Mark the intake line `[PROCESSED]` and link the generated file.

### 11b. Implementing a selected requirement (`project/requirements/`)

When a requirement is selected for implementation:

1. Create `docs/project/requirements/requirement_<name>/` and **move** the
   `requirement_<name>.md` into it.
2. **PLAN MODE first** — write the analysis + implementation plan
   (`template_analysis.md`) before any code.
3. **ACT MODE** — implement, then write `completion_report.md`
   (`template_completion_report.md`), output its summary in chat, sync affected
   `/docs`, and update both READMEs and the requirement status.
4. On completion **move** `requirement_<name>/` to `docs/completed/requirements/`
   and update `docs/README.md` + `docs/completed/README.md`.

### 11c. ⚠️ No Git Actions (security rule, always)

Never run any Git/GitHub write or history command (`git add`, `commit`, `push`,
`pull`, `merge`, `branch`, `reset`, `checkout`, `stash`, `gh`). All repository
and GitHub operations are performed manually by the user. Read-only `git status`
is the sole permitted exception. This rule overrides any conflicting instruction.

Full workflow: `docs/project/README.md` · `docs/completed/README.md` · `docs/templates/00_README.md`.

---

## 11d. Template-library alignment (v1.13.0, 2026-12-28)

The local template library (`../AI_PROJECT_TEMPLATES`) was standardized and expanded.
For cinema tasks, route through the template `TEMPLATE_INDEX.md` / `roles/_routing_matrix.md`:

| Cinema task | Template artefact |
|---|---|
| Seat holds / booking / ticketing | `skills/ticketing-booking-workflows/` · `skills/concurrency-seat-locking/` · `blueprints/architecture/reservation-state-machine.md` |
| POS cash register / receipts | `blueprints/backend/pos-workflow.md` · `skills/pos-receipt-workflow/` · `skills/pos-universal-access-gate/` |
| Dynamic pricing | `blueprints/backend/dynamic-pricing-engine.md` |
| Loyalty / membership | `skills/membership-loyalty-engine/` · `roles/engineering/membership-loyalty-specialist.md` |
| QR e-ticket | `skills/qr-ticket-validation/` |
| Webhook queue | `blueprints/backend/webhook-delivery-queue.md` |
| LDAP / SSO / IAM | `blueprints/architecture/ldap-sso-integration.md` |
| Multi-instance hub | `blueprints/architecture/multi-instance-sync-hub.md` |
| Seat-map UI / floor plan | `blueprints/frontend/seat-map-rendering.md` · `skills/interactive-seat-map-ui/` · `roles/design-ux/spatial-svg-ui-designer.md` |
| Collapsible programme / admin shell | `blueprints/frontend/collapsible-program-ui.md` · `blueprints/frontend/admin-shell-panel.md` |
| Bilingual DE/EN runtime | `blueprints/backend/i18n-bilingual-runtime.md` |
| Accounting / DATEV export | `skills/revenue-accounting-export/` |
| Compose dev-stack profiles | `blueprints/infrastructure/compose-profile-lifecycle.md` |
| Rust ContainerControl GUI | `blueprints/desktop/rust-desktop-gui-egui.md` |
| Bundled pack for POS/commerce | `roles/packs/booking-pos-commerce/README.md` |

Archived legacy scaffold (template library): `archive/legacy-v1/` — never route there.

---

## 12. AI Production & 3-Tier Asset Escalation Pipeline

> Added via `00_PROJECT_TEMPLATES` integration (2026-12-17). Extends §1–§11c for
> AI/media asset work; it does not change the rules above.

### 12.1 Ground truth (single source of truth)
- Workstation hardware/tools/AI stack: `docs/architecture/knowledge/02_TECH_STACK_AND_INFRA.md`
  (`docs/SYSTEM_INVENTORY.md` symlink is currently absent — see Deepdrift report 01). Reference it; never duplicate.
- Canonical escalation rules: `rules/3-tier-pipeline.md` in the local template library
  (`../AI_PROJECT_TEMPLATES/rules/3-tier-pipeline.md`; renamed from `rules/3TIER_PIPELINE.md` in v1.13.0).
- Cinema production pipeline: `docs/processes/PIPELINE_SPEC.md`.
- API routing & cost matrix: `docs/processes/API_ROUTING_MATRIX.md`.
- **Development model routing (Rev. 52, all via OpenRouter):** Plan Mode
  `qwen/qwen3.6-plus` (escalation `qwen/qwen4-max`, < 5 % of planning tokens);
  Act Mode `deepseek/deepseek-v4.1-flash-1214` (supporting:
  `deepseek/deepseek-v4.1-flash`, `qwen/qwen3.6-flash`, `qwen/qwen4-35b-a3b`)
  — see `docs/reference/status_history/effort_estimate_ai_vs_developers.md` ch. 14
  and `docs/reference/finops/ledger.md` §2.

### 12.2 3-Tier Asset & AI Escalation Pipeline (mandatory)
1. **Tier 1 — Deterministic code-first (always first):** icons/SVGs/diagrams/
   UI placeholders, 3D stubs, synthesized audio via code + CLI — use
   `../AI_PROJECT_TEMPLATES/scripts/asset_generator/` (stdlib-only: icon/audio/
   diagram/3d) or existing `app/tools/` generators. Exhaust Tier 1 before any model.
2. **Tier 2 — Local AI:** `$HOME/.lmstudio` (LLM text/code/prompt work on
   64 GiB RAM) and `$HOME/pinokio` (image/audio/TTS/light video: `comfy`,
   `fooocus`, `VoiceStudio-Pinokio`). Inspect existing local models/workflows
   FIRST; respect Radeon 680M iGPU thermal + shared-memory limits; keep iGPU jobs
   short/iterative and offload heavy renders.
3. **Tier 3 — Cost-optimized cloud APIs:** OpenRouter (reasoning/coding/batch),
   Higgsfield (cinema-grade video beyond iGPU), HuggingFace Inference / Groq /
   Freesound (free first). Paid calls require a cost/benefit note + explicit
   approval (`docs/processes/API_ROUTING_MATRIX.md` §4).

### 12.3 Boundaries (unchanged)
- No framework/Composer/npm/CDN in `app/` (§6/§10 still apply).
- All code/identifiers/docs remain English (§9). Secrets only from `.env`.
- No Git actions (§11c).

---

## 13. Documentation, Mockups & Simulation Governance (mandatory — 2026-12-29)

| # | Rule |
|---|---|
| 1 | **≤ 2 `.md` files in any root:** `docs/` root, `Project_Reference/` root and `Reference <PROJECT>/` roots hold at most 2 `.md` files (`LICENSE` stays plain text). Detailed docs live in subfolders. |
| 2 | **Completed lifecycle:** when a planned feature/task is finished, move its `.md` documentation (e.g. requirement folder with `completion_report.md`) to `docs/completed/` immediately and mark it completed in the index (`docs/completed/README.md`). Active folders (`docs/project/`, `docs/processes/`, `docs/design/`) hold ongoing work only. |
| 3 | **Mockups before UI:** inspect `docs/design/mockups/` and `docs/design/` (incl. `docs/design/MOCKUP_AND_UI_DESIGN_PLAN.md`) BEFORE implementing any UI/frontend feature. Naming, screen inventory, breakpoints, design-to-code mapping: `docs/design/mockups/README.md`. |
| 4 | **Max 15 simulation containers:** strictly enforce the ≤ 15 simulation-container budget (dev/test). New simulation capability MUST be merged into an existing container or the fleet reorganized by functional cohesion — never add a 16th container. Blueprint: `docs/design/MOCKUP_AND_UI_DESIGN_PLAN.md` §4. |
| 5 | **File cap:** Markdown files stay under 350 lines or start with a table of contents; code files have no line limit; English only; zero secrets in docs/mockups. |
| 6 | **Retention & consolidation (2027-01-01):** the last 2 milestones keep their full documentation in `docs/completed/milestones/` (Rev. 120/121 gastronomy · Rev. 114 device registration); everything older is condensed into `SUMMARY.md` files (`docs/archive/*/SUMMARY.md`, `docs/project/topics/09_Testing_QA_and_Operations/archive/SUMMARY.md`, `docs/project/topics/99_undievinet/SUMMARY.md`). `docs/toolbox/` is frozen — never part of a docs reorg. |

Lifecycle folders: `docs/project/` · `docs/processes/` · `docs/design/` · `docs/completed/` — navigation index: `docs/README.md` (`docs/project/` is the single active hub: `topics/` · `features/` · `requirements/` · `roadmap/`).
Docs root: `docs/README.md` (index) + `docs/PROJECT_CHARTER.md` only.

