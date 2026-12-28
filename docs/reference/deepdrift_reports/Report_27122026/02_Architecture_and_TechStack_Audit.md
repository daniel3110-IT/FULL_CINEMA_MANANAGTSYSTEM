# 02 — Architecture & Tech Stack Audit

> **Wave:** Deepdrift Audit · **Date:** 2026-12-27 · **Baseline:** Rev. 107 (measured) · **Tier:** T3 · **Language:** English.
> **Scope:** directory layout, entry points, runtimes, dependencies, build pipeline, external services, module coupling. No code changes.

## 1. Stack matrix (verified)

| Layer | As built | Evidence | Verdict |
|---|---|---|---|
| Runtime | PHP 8.5, Apache `mod_php` | `Dockerfile:26` (`FROM php:8.5-apache`); extensions `mysqli pdo_mysql ldap intl` (`Dockerfile:36`) | consistent with `AGENTS.md:12` |
| Database | MariaDB 11.4, DB `cinemagsys`, user `cinehaus_app` DML-only | `app/sql/cinehausdb.sql:29-31`; `docker-compose.dev.yml:66`; `dev_and_test/docker_containers/docker-compose.yml:147,194` | dev 11.4 ✅; root prod compose `mariadb:11` (`docker-compose.yml:57`) ❌ unpinned |
| Frontend | Server-rendered PHP + vanilla JS/CSS (`ch-*` system) | 30 JS + 31 CSS in `app/assets/`; no bundler config anywhere | consistent |
| Dependencies | none (no Composer, no npm) | no `composer.json`/`package.json`/`node_modules` at root | consistent with `AGENT.md:163` |
| Tooling | Python 3.12 (CI pin), stdlib + customtkinter (venv) | `.github/workflows/ci.yml:45`; `dev_and_test/cinema_containercontrol_py/requirements.txt` | docs say 3.11+ (`docs/architecture/guidelines/ARCHITECTURE.md:17`) — minor drift |
| CI | GitHub Actions: static + php-gates | `.github/workflows/ci.yml:37-52` | present |

## 2. Repository layout as built (root, measured)

```
AGENT.md · AGENTS.md · PROJECT_PROFILE.yaml · .clinerules · .env.example
app/           front controller + MVC + includes + cli + sql + assets + tools + api
database/      README.md + seeds/dev_test/ (sql ×4, seed_manifest.json, run_dev_test_seeds.sh)
dev_and_test/  docker_containers/ · simulations/ · tests/ · e2e/ · cinema_containercontrol_py/
               seeding/ · tools_dev/ · credentials/ · services/sim_base/ · bin/ · assets/ · test_assets_media/
docker/        apache-vhost.conf · local-apache/cinehaus.local.conf
docs/          662 .md files (see report 07)
scripts/       test_setup.sh · test_reset.sh · seed_dev.sh · seed_dolibarr_gastro*.php · prod_5container_preflight.sh
workflows/     05-vertical-slice-protocol.md (single file)
docker-compose.yml · docker-compose.dev.yml · docker-compose.prod.apps.yml · Dockerfile
phpcs.xml.dist · phpstan.neon · ruff.toml · FEATURES.md · SYSTEM_*/DOCKER_*/INTERFACES_* root docs
output_test/   EMPTY stray directory
planning/      EMPTY stray directory
```

| Finding | Sev | Evidence | Fix |
|---|---|---|---|
| Root dirs `output_test/` and `planning/` are empty and undocumented in `AGENT.md` §3 | LOW | repo root listing; `AGENT.md:28-48` | delete (human) or add to repo map |
| `docker/` and `workflows/` not in the `AGENT.md` §3 repo map | LOW | `AGENT.md:28-48` | add the two rows to the map |
| `dev_and_test/cinema_containercontrol_py/.venv` (17 MB, untracked) still on disk | LOW | `du -sh` = 17M; `git ls-files …/.venv` = 0 | delete locally; keep `requirements.txt` |

## 3. Entry points (verified)

| Entry | Path | Lines | Role |
|---|---|---|---|
| Web front controller | `app/index.php` | 601 | security headers → session → i18n switch → enum `Seite` (112 cases) + 47 aliases → app-mode → `route_guard()` → dispatch |
| Health probe | `app/healthz.php` | 575 B | lightweight probe (guard-bypassing, documented in-file) |
| REST API v1 | `app/api/index.php` | 683 | token (`X-API-Token`), 29 case labels, 300 req/min, lockout |
| REST API v2 | `app/api/v2.php` | 253 | session + CSRF + active-membership gate |
| Internal API | `app/api/internal.php` | 311 | `X-Service-Token` (≥16 chars), container-gated (`api`/`all`) |
| AI API | `app/api/ai.php` | 206 | AI bridge endpoint |
| API specs | `app/api/openapi.yaml` (175) · `app/api/v2_openapi.yaml` (398) · `docs/reference/openapi/cinehaus-api-v2.yaml` · `cinehaus-internal-api-v1.yaml` | — | contracts |
| CLI | `app/cli/` | 48 entries | seeders (27+), ops (backup, gdpr_delete, mail_queue, webhook_cron, …) |

## 4. Container modes & data gateway

| Mode | Allowlist source | Evidence |
|---|---|---|
| `all` (default monolith) | nothing enforced | `app/includes/app_mode.php:25-30,89-96` |
| `public` | explicit list (incl. `fanshop`, `api_rev85`, `sso`, `sso_callback`, `news_rss`, `display`, `api_public_display`) | `app_mode.php:38-61` |
| `admin` | `seiten_recht_map()` keys minus POS/scan/kiosk/control + JSON chat endpoints | `app_mode.php:77-83` |
| `pos` | `admin_pos`, `admin_pos_bon`, `admin_scan`, `kiosk`, login/logout/sso | `app_mode.php:62` |
| `control` | `cinema_control` + auth routes | `app_mode.php:65` |
| `kiosk_display` (Rev. 107) | `display`, `api_public_display`, `news_rss` | `app_mode.php:64` |
| `api` | no web routes; internal API only | `app_mode.php:68`; `internal.php:80-82` |
| Data gateway | `CINEHAUS_DATA_MODE=direct` default | `app/includes/data_gateway.php`; `.env.example:74` |

**Finding ARCH-01 (MEDIUM):** the data-gateway lockdown (S16) is still transitional (`direct`) — UI containers hold DB credentials. Fix: complete the per-module flip to `service` per `docs/project/topics/00_OPEN_TOPICS/Rev83_Unified_Luxury/` slice plan.

## 5. External services & coupling

| Service | Client include | Contract evidence | Switch |
|---|---|---|---|
| LDAP | `app/includes/ldap_client.php` (633 lines), `auth_ldap.php`, `ldap_config.php` | never-throw `['ok','data','error']` (`docs/architecture/guidelines/CODING_GUIDELINES.md:55`) | `integration_enabled()` → `integrations.json` → env → OFF (`app/includes/integrations.php`) |
| Nextcloud | `nextcloud_client.php`, `talk_client.php` | same contract | flag |
| Authentik SSO | `sso_bridge.php`, `sso_client.php`, `sso_config.php`, `sso_endpoints.php` | `CINEHAUS_SSO_SECRET` (`.env.example:52-58`) | flag + secret |
| Dolibarr / Invoice Ninja | `erp_client.php`, `dolibarr_gastro.php` | `DOLIBARR_API_KEY`, `INVOICE_NINJA_API_TOKEN` (`.env.example:81-90`) | flag |
| Mail (SIM SMTP) | `app/includes/mail.php` (375 lines) | `mail_sim_url` default `http://localhost:8184` (`mail.php:28-31`) | flag |
| Payments | `payments.php`, `pos_payment.php`, `pos_payment_client.php` | sim URLs `localhost:8081-8084` (`payments.php:68-71`; `admin_system.php` view :442-569) | flag `payment_sim` |
| LLM / Image | `llm_bridge.php`, `image_bridge.php` (431 lines), `ai.php` (456 lines) | LM Studio `localhost:1234` (`PROJECT_PROFILE.yaml:113`), fallback chain `.env.example:107-123` | admin DB first, env fallback |
| Docker status proxy | `docker_client.php`, `docker_status_widget.php` | read-only (`DOCKER_PROXY_URL` `.env.example:125-130`) | n/a |
| URL registry | `service_urls.php` + `config.php:52-62` | `CINEHAUS_URL_*` env, no hardcoded hosts in views | ✅ Rev. 90 pattern |

**Finding ARCH-02 (LOW):** `app/views/admin_system.php:442-455,569` embeds `http://localhost:8081-8084` defaults as HTML field values — acceptable Dev defaults, but should read `service_url()` for consistency.

## 6. Compose topology (measured top-level service-key counts)

| File | Top-level keys | Note |
|---|---|---|
| `docker-compose.yml` (prod monolith) | 6 | `mariadb:11` at `:57` (unpinned) |
| `docker-compose.dev.yml` (quickdev) | 4 | `mariadb:11.4` at `:66` |
| `docker-compose.prod.apps.yml` (5-container split) | 10 | prod apps |
| `dev_and_test/docker_containers/docker-compose.yml` | 36 | full dev stack |
| `dev_and_test/docker_containers/docker-compose.sim.yml` | 34 | simulation fleet |
| `dev_and_test/docker_containers/docker-compose.db-debug.yml`, `.labels.yml`, `.sim.labels.yml` | — | overlays |

**Finding ARCH-03 (MEDIUM):** root prod compose pins `mariadb:11` (`docker-compose.yml:57`) while dev uses `11.4` — pin `mariadb:11.4` for reproducibility (carried over from 2026-12-24, still open).

## 7. Registries & tooling coupling

| Registry | Path | Count | Consumers |
|---|---|---|---|
| Container registry v2 | `dev_and_test/cinema_containercontrol_py/container_registry.json` | **60 services** (rev 87, version 2) | ContainerControl GUI |
| Stack registry (legacy) | `dev_and_test/tools_dev/stack_registry.json` | **54 services** | web `cinema_control_lib.php` Sim Deck |
| Integrations file | `dev_and_test/docker_containers/integrations.json` (+ `.example.json`) | — | `integration_enabled()` |

**Finding ARCH-04 (HIGH):** dual-registry divergence persists (54 vs 60; docs claim 63 at `AGENT.md:59`/`docs/README.md:168`) — make registry v2 the single source, generate the legacy view; verify with the registry tests in `dev_and_test/tests/`.

## 8. Findings register (summary)

| ID | Sev | Finding | Evidence | Fix |
|---|---|---|---|---|
| ARCH-01 | MEDIUM | Data gateway still `direct` (S16 open) | `app/includes/data_gateway.php`; `.env.example:74` | finish per-module `service` flip (Rev83 plan) |
| ARCH-02 | LOW | Hardcoded localhost defaults in admin view fields | `app/views/admin_system.php:442-455,569` | use `service_url()` |
| ARCH-03 | MEDIUM | `mariadb:11` unpinned (prod compose) | `docker-compose.yml:57` | pin `mariadb:11.4` |
| ARCH-04 | HIGH | Dual registries 54 vs 60 vs docs 63 | `stack_registry.json`; `container_registry.json` | single source of truth: v2 |
| ARCH-05 | HIGH | Rust GUI claim has no code backing | `AGENT.md:59-60`; `PROJECT_PROFILE.yaml:109`; 0 `.rs`/`Cargo.toml` | correct docs or land crate |
| ARCH-06 | LOW | Stray empty dirs `output_test/`, `planning/`; `docker/`+`workflows/` unmapped | repo root; `AGENT.md:28-48` | cleanup + map update |
| ARCH-07 | MEDIUM | `auth.php` 820 lines centralises auth/RBAC (coupling hotspot) | `app/includes/auth.php:472-482,496,605` | split by domain |

